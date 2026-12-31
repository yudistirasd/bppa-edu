<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseRegistration;
use App\Models\ParticipantProfile;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use App\Services\LandingContentService;
use App\Services\ReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function receipt(Request $request, CourseRegistration $registration, ReceiptService $receiptService): View
    {
        return $receiptService->render($registration, $request->query('variant') !== 'bg');
    }
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $wave = $request->string('wave')->toString();
        $search = trim($request->string('search')->toString());

        $query = CourseRegistration::query()
            ->with([
                'user:id,name,email,participant_code',
                'user.participantProfile:id,user_id,photo_path',
                'courseClass:id,name,category',
            ])
            ->latest();

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($wave !== '' && $wave !== 'all') {
            $query->where('wave_id', $wave);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('registration_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('participant_code', 'like', "%{$search}%");
                    });
            });
        }

        $registrations = $query->get()->map(fn (CourseRegistration $reg) => [
            'id' => $reg->id,
            'registration_number' => $reg->registration_number,
            'participant_id' => $reg->user?->id,
            'participant_code' => $reg->user?->participant_code,
            'participant_name' => $reg->user?->name ?? '-',
            'participant_email' => $reg->user?->email ?? '-',
            'photo_url' => ($reg->user && $reg->user->participantProfile?->photo_path)
                ? route('participant-photos.show', $reg->user)
                : null,
            'wave_id' => $reg->wave_id,
            'wave_name' => $reg->wave_name,
            'class_name' => $reg->courseClass?->name ?? '-',
            'purchase_type' => $reg->purchase_type,
            'meeting_count' => $reg->meeting_count,
            'total_amount' => $reg->total_amount,
            'status' => $reg->status,
            'created_at' => $reg->created_at?->toIso8601String(),
        ]);

        $counts = CourseRegistration::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $waves = CourseRegistration::query()
            ->select('wave_id', 'wave_name')
            ->distinct()
            ->orderBy('wave_name')
            ->get();

        return Inertia::render('admin/RegistrationsManager', [
            'registrations' => $registrations,
            'counts' => [
                'all' => array_sum($counts),
                'pending_review' => (int) ($counts['pending_review'] ?? 0),
                'needs_revision' => (int) ($counts['needs_revision'] ?? 0),
                'awaiting_payment' => (int) ($counts['awaiting_payment'] ?? 0),
                'payment_verification' => (int) ($counts['payment_verification'] ?? 0),
                'paid' => (int) ($counts['paid'] ?? 0),
            ],
            'waves' => $waves,
            'filters' => [
                'status' => $status !== '' ? $status : 'all',
                'wave' => $wave !== '' ? $wave : 'all',
                'search' => $search,
            ],
            'dummyAccount' => session('dummy_account'),
        ]);
    }

    public function generateDummyParticipant(): RedirectResponse
    {
        $suffix = Str::lower(Str::random(5));
        do {
            $code = 'D'.strtoupper(Str::random(5));
        } while (User::where('participant_code', $code)->exists());
        $email = "dummy.{$suffix}@bbpedu.com";
        $password = 'password';
        $name = 'Peserta Dummy '.strtoupper($suffix);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make($password),
            'role' => 'peserta',
        ]);
        $user->forceFill(['participant_code' => $code])->save();

        ParticipantProfile::create([
            'user_id' => $user->id,
            'full_name' => $name,
            'father_name' => 'Ayah Dummy',
            'mother_name' => 'Ibu Dummy',
            'parent_phone' => '081200000001',
            'participant_phone' => '081200000002',
            'address' => 'Jl. Testing Dummy No. 1',
            'completed_at' => now(),
        ]);

        session()->flash('dummy_account', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'participant_code' => $code,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Akun dummy berhasil dibuat: {$email} (password: {$password})",
        ]);

        return back();
    }

    public function destroy(CourseRegistration $registration): RedirectResponse
    {
        $number = $registration->registration_number;
        $registration->delete();

        app(LandingContentService::class)->forgetCache();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pendaftaran {$number} berhasil dihapus.",
        ]);

        return redirect()->route('admin.registrations.index');
    }

    public function show(CourseRegistration $registration): Response
    {
        $registration->load([
            'user.participantProfile',
            'courseClass:id,name,slug,category,total_meetings',
            'items.courseMaterial:id,meeting_label,title,sort_order',
            'bankAccount:id,bank_name,account_number,account_holder',
            'reviewer:id,name',
            'paymentVerifier:id,name',
        ]);

        $profile = $registration->user?->participantProfile;

        return Inertia::render('admin/RegistrationDetail', [
            'registration' => [
                'id' => $registration->id,
                'registration_number' => $registration->registration_number,
                'wave_name' => $registration->wave_name,
                'status' => $registration->status,
                'purchase_type' => $registration->purchase_type,
                'meeting_count' => $registration->meeting_count,
                'subtotal_amount' => $registration->subtotal_amount,
                'registration_fee_amount' => $registration->registration_fee_amount,
                'merchandise_items' => $registration->merchandise_items ?? [],
                'merchandise_amount' => (int) ($registration->merchandise_amount ?? 0),
                'total_amount' => $registration->total_amount,
                'admin_note' => $registration->admin_note,
                'reviewed_by' => $registration->reviewer?->name,
                'reviewed_at' => $registration->reviewed_at?->toIso8601String(),
                'created_at' => $registration->created_at?->toIso8601String(),
                'course_class' => $registration->courseClass,
                'participant' => [
                    'id' => $registration->user?->id,
                    'participant_code' => $registration->user?->participant_code,
                    'name' => $registration->user?->name,
                    'email' => $registration->user?->email,
                    'full_name' => $profile?->full_name,
                    'father_name' => $profile?->father_name,
                    'mother_name' => $profile?->mother_name,
                    'parent_phone' => $profile?->parent_phone,
                    'participant_phone' => $profile?->participant_phone,
                    'address' => $profile?->address,
                    'photo_url' => ($registration->user && $profile?->photo_path)
                        ? route('participant-photos.show', $registration->user)
                        : null,
                ],
                'items' => $registration->items
                    ->sortBy(fn ($item) => $item->courseMaterial?->sort_order ?? 0)
                    ->values()
                    ->map(fn ($item) => [
                        'id' => $item->id,
                        'meeting_label' => $item->courseMaterial?->meeting_label,
                        'title' => $item->courseMaterial?->title,
                        'unit_price' => $item->unit_price,
                    ]),
                'tata_tertib' => [
                    'name' => $registration->tata_tertib_name,
                    'status' => $registration->tata_tertib_status,
                    'note' => $registration->tata_tertib_note,
                    'url' => $registration->tata_tertib_path ? "/registrations/{$registration->id}/files/tata_tertib" : null,
                ],
                'surat_pernyataan' => [
                    'name' => $registration->surat_pernyataan_name,
                    'status' => $registration->surat_pernyataan_status,
                    'note' => $registration->surat_pernyataan_note,
                    'url' => $registration->surat_pernyataan_path ? "/registrations/{$registration->id}/files/surat_pernyataan" : null,
                ],
                'payment' => [
                    'bank_account' => $registration->bankAccount,
                    'proof_name' => $registration->payment_proof_name,
                    'proof_url' => $registration->payment_proof_path ? "/registrations/{$registration->id}/files/payment_proof" : null,
                    'sender_name' => $registration->payment_sender_name,
                    'bank_name' => $registration->payment_bank_name,
                    'transferred_at' => $registration->payment_transferred_at?->toDateString(),
                    'submitted_at' => $registration->payment_submitted_at?->toIso8601String(),
                    'verified_by' => $registration->paymentVerifier?->name,
                    'verified_at' => $registration->payment_verified_at?->toIso8601String(),
                    'note' => $registration->payment_note,
                ],
            ],
        ]);
    }

    public function approveDocuments(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless(in_array($registration->status, ['pending_review', 'needs_revision'], true), 422);

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $registration->update([
            'status' => 'awaiting_payment',
            'tata_tertib_status' => 'approved',
            'tata_tertib_note' => null,
            'surat_pernyataan_status' => 'approved',
            'surat_pernyataan_note' => null,
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $registration->loadMissing(['user', 'courseClass:id,name']);
        $registration->user?->notify(new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'awaiting_payment',
            title: 'Berkas Pendaftaran Disetujui',
            message: "{$registration->registration_number} ({$registration->courseClass?->name}): berkas disetujui. Silakan lakukan pembayaran.",
            variant: 'success',
            actionUrl: "/peserta/pendaftaran/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berkas disetujui. Instruksi pembayaran kini tampil di akun peserta.']);

        return back();
    }

    public function requestRevision(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless(in_array($registration->status, ['pending_review', 'needs_revision'], true), 422);

        $validated = $request->validate([
            'revise_tata_tertib' => ['nullable', 'boolean'],
            'tata_tertib_note' => ['nullable', 'string', 'max:1000'],
            'revise_surat_pernyataan' => ['nullable', 'boolean'],
            'surat_pernyataan_note' => ['nullable', 'string', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $reviseTata = (bool) ($validated['revise_tata_tertib'] ?? false);
        $reviseSurat = (bool) ($validated['revise_surat_pernyataan'] ?? false);

        if (! $reviseTata && ! $reviseSurat) {
            throw ValidationException::withMessages([
                'revise_tata_tertib' => 'Pilih minimal satu berkas yang perlu dikoreksi.',
            ]);
        }

        if ($reviseTata && trim((string) ($validated['tata_tertib_note'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'tata_tertib_note' => 'Catatan koreksi tata tertib wajib diisi.',
            ]);
        }

        if ($reviseSurat && trim((string) ($validated['surat_pernyataan_note'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'surat_pernyataan_note' => 'Catatan koreksi surat pernyataan wajib diisi.',
            ]);
        }

        $registration->update([
            'status' => 'needs_revision',
            'tata_tertib_status' => $reviseTata ? 'needs_revision' : 'approved',
            'tata_tertib_note' => $reviseTata ? $validated['tata_tertib_note'] : null,
            'surat_pernyataan_status' => $reviseSurat ? 'needs_revision' : 'approved',
            'surat_pernyataan_note' => $reviseSurat ? $validated['surat_pernyataan_note'] : null,
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $registration->loadMissing(['user', 'courseClass:id,name']);
        $registration->user?->notify(new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'needs_revision',
            title: 'Berkas Pendaftaran Perlu Koreksi',
            message: "{$registration->registration_number} ({$registration->courseClass?->name}): mohon periksa catatan koreksi admin dan upload ulang.",
            variant: 'warning',
            actionUrl: "/peserta/pendaftaran/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permintaan koreksi berkas dikirim ke peserta.']);

        return back();
    }

    public function verifyPayment(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless($registration->status === 'payment_verification', 422);

        $validated = $request->validate([
            'payment_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $registration->update([
            'status' => 'paid',
            'payment_verified_by' => $request->user()->id,
            'payment_verified_at' => now(),
            'payment_note' => $validated['payment_note'] ?? null,
        ]);

        $registration->loadMissing(['user', 'courseClass:id,name']);
        $registration->user?->notify(new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'paid',
            title: 'Pembayaran Terverifikasi (Lunas)',
            message: "{$registration->registration_number} ({$registration->courseClass?->name}): pembayaran lunas dan akses kelas sudah dibuka.",
            variant: 'success',
            actionUrl: "/peserta/pendaftaran/{$registration->id}",
        ));

        app(\App\Services\LandingContentService::class)->forgetCache();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pembayaran dinyatakan lunas. Akses kelas peserta sudah dibuka.']);

        return back();
    }

    public function rejectPayment(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless($registration->status === 'payment_verification', 422);

        $validated = $request->validate([
            'payment_note' => ['required', 'string', 'max:1000'],
        ], [
            'payment_note.required' => 'Alasan penolakan bukti transfer wajib diisi.',
        ]);

        $registration->update([
            'status' => 'awaiting_payment',
            'payment_verified_by' => $request->user()->id,
            'payment_verified_at' => now(),
            'payment_note' => $validated['payment_note'],
        ]);

        $registration->loadMissing(['user', 'courseClass:id,name']);
        $registration->user?->notify(new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'awaiting_payment',
            title: 'Bukti Pembayaran Ditolak',
            message: "{$registration->registration_number} ({$registration->courseClass?->name}): {$validated['payment_note']}",
            variant: 'warning',
            actionUrl: "/peserta/pendaftaran/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bukti transfer ditolak. Peserta diminta mengupload ulang.']);

        return back();
    }
}
