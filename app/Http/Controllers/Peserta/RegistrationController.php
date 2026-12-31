<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CourseClass;
use App\Models\CourseRegistration;
use App\Models\LandingSection;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use App\Services\LandingContentService;
use App\Services\MediaStorageService;
use App\Services\ParticipantAccessService;
use App\Services\ReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly ParticipantAccessService $access,
        private readonly MediaStorageService $mediaStorage,
        private readonly LandingContentService $landingContent,
        private readonly ReceiptService $receiptService,
    ) {}

    public function statuses(Request $request): JsonResponse
    {
        $rows = CourseRegistration::query()
            ->with('courseClass:id,name')
            ->where('user_id', $request->user()->id)
            ->get(['id', 'registration_number', 'course_class_id', 'status'])
            ->map(fn (CourseRegistration $reg) => [
                'id' => $reg->id,
                'registration_number' => $reg->registration_number,
                'class_name' => $reg->courseClass?->name ?? 'Kelas',
                'status' => $reg->status,
            ]);

        return response()->json([
            'registrations' => $rows,
        ]);
    }

    public function index(Request $request): Response
    {
        $registrations = CourseRegistration::query()
            ->with(['courseClass:id,name,slug,category', 'items.courseMaterial:id,meeting_label,title'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (CourseRegistration $reg) => [
                'id' => $reg->id,
                'registration_number' => $reg->registration_number,
                'wave_name' => $reg->wave_name,
                'class_name' => $reg->courseClass?->name ?? '-',
                'purchase_type' => $reg->purchase_type,
                'meeting_count' => $reg->meeting_count,
                'total_amount' => $reg->total_amount,
                'status' => $reg->status,
                'tata_tertib_status' => $reg->tata_tertib_status,
                'surat_pernyataan_status' => $reg->surat_pernyataan_status,
                'created_at' => $reg->created_at?->toIso8601String(),
            ]);

        return Inertia::render('peserta/RegistrationsIndex', [
            'registrations' => $registrations,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $hasPriorRegistration = $this->access->hasAnyPriorRegistration($user);
        $occupiedSeats = $this->access->getOccupiedSeatCounts();
        $waves = $this->availableWaves();

        $publicContent = $this->landingContent->getPublicContent();
        $classCovers = collect($publicContent['packages'] ?? [])
            ->pluck('coverUrl', 'id')
            ->all();

        $classes = CourseClass::query()
            ->where('is_active', true)
            ->with(['materials' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (CourseClass $class) use ($user, $occupiedSeats, $classCovers) {
                $unlockedIds = $this->access->getUnlockedMaterialIds($user, $class);
                $remaining = $this->access->getRemainingSequentialMaterials($user, $class);
                $hasPaidPackage = $this->access->hasPaidPackageAccess($user, $class);
                $classCoverUrl = $this->mediaStorage->url($class->cover_disk, $class->cover_path, $class->cover_url)
                    ?? ($classCovers[$class->slug] ?? null);
                $registrationFee = $this->access->resolveRegistrationFee($class, $user);
                $examFee = $this->access->resolveExamFee($class, $user);
                $hasPaidInClass = $this->access->hasPaidInClass($user, $class);
                $discountPercent = (int) ($class->discount_percent ?? 0);
                $normalPackageTotal = ($class->total_meetings * $class->per_meeting_fee) + $registrationFee + $examFee;
                $grossPackage = $class->package_fee + $registrationFee + $examFee;
                $discountAmount = (int) round($grossPackage * ($discountPercent / 100));
                $afterDiscount = max(0, $grossPackage - $discountAmount);

                return [
                    'id' => $class->id,
                    'slug' => $class->slug,
                    'name' => $class->name,
                    'category' => $class->category,
                    'summary' => $class->summary,
                    'outputs' => $class->outputs ?? [],
                    'cover_url' => $classCoverUrl,
                    'total_meetings' => $class->total_meetings,
                    'package_fee' => $class->package_fee,
                    'exam_fee' => $examFee,
                    'gross_package_total' => $grossPackage,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'total_after_discount' => $afterDiscount,
                    'per_meeting_fee' => $class->per_meeting_fee,
                    'registration_fee' => $registrationFee,
                    'normal_package_total' => $normalPackageTotal,
                    'savings_amount' => max(0, $normalPackageTotal - $afterDiscount),
                    'package_discount_note' => $class->package_discount_note,
                    'is_recommended_package' => $class->is_recommended_package,
                    'quota' => max(0, (int) $class->quota - ($occupiedSeats[$class->id] ?? 0)),
                    'has_paid_package' => $hasPaidPackage,
                    'has_paid_in_class' => $hasPaidInClass,
                    'unlocked_count' => count($unlockedIds),
                    'remaining_meetings' => $remaining->map(fn ($m) => [
                        'id' => $m->id,
                        'meeting_label' => $m->meeting_label,
                        'title' => $m->title,
                        'cover_url' => $this->mediaStorage->url($m->cover_disk, $m->cover_path, $m->cover_url)
                            ?? $classCoverUrl,
                    ])->values(),
                ];
            });

        return Inertia::render('peserta/RegistrationCreate', [
            'waves' => $waves,
            'classes' => $classes,
            'hasPriorRegistration' => $hasPriorRegistration,
            'templates' => $this->resolveRegistrationTemplates(),
            'merchandise' => $this->resolveMerchandiseCatalog($publicContent),
        ]);
    }

    /**
     * @param  array<string, mixed>  $publicContent
     * @return array{title: string, subtitle: string, items: array<int, array{name: string, price: int, image: string|null}>}|null
     */
    private function resolveMerchandiseCatalog(array $publicContent): ?array
    {
        $section = $publicContent['sections']['merchandise'] ?? null;
        if (! is_array($section) || ! ($section['is_visible'] ?? true)) {
            return null;
        }

        $payload = is_array($section['payload'] ?? null) ? $section['payload'] : [];
        $items = collect(is_array($payload['items'] ?? null) ? $payload['items'] : [])
            ->filter(fn ($item) => is_array($item) && trim((string) ($item['name'] ?? '')) !== '')
            ->map(fn (array $item) => [
                'name' => trim((string) $item['name']),
                'price' => max(0, (int) ($item['price'] ?? 0)),
                'image' => isset($item['image']) && is_string($item['image']) && trim($item['image']) !== ''
                    ? trim($item['image'])
                    : null,
            ])
            ->values()
            ->all();

        if ($items === []) {
            return null;
        }

        return [
            'title' => trim((string) ($payload['title'] ?? 'Merchandise Resmi')) ?: 'Merchandise Resmi',
            'subtitle' => trim((string) ($payload['subtitle'] ?? '')),
            'items' => $items,
        ];
    }

    /**
     * @return array{tata_tertib_url: string|null, surat_pernyataan_url: string|null}
     */
    private function resolveRegistrationTemplates(): array
    {
        $section = LandingSection::query()->where('key', 'registration_templates')->first();
        $payload = is_array($section?->payload) ? $section->payload : [];

        $resolve = function (string $type) use ($payload): ?string {
            $entry = is_array($payload[$type] ?? null) ? $payload[$type] : null;
            if ($entry && ! empty($entry['path'])) {
                return route('registration-templates.download', $type);
            }

            return null;
        };

        return [
            'tata_tertib_url' => $resolve('tata_tertib'),
            'surat_pernyataan_url' => $resolve('surat_pernyataan'),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $waves = collect($this->availableWaves())->keyBy('id');

        $validated = $request->validate([
            'wave_id' => ['required', 'string', Rule::in($waves->keys()->all())],
            'course_class_id' => ['required', 'uuid', 'exists:course_classes,id'],
            'purchase_type' => ['required', Rule::in(['package', 'per_meeting'])],
            'meeting_count' => ['nullable', 'integer', 'min:1', 'required_if:purchase_type,per_meeting'],
            'tata_tertib_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'surat_pernyataan_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'merchandise' => ['nullable', 'array'],
            'merchandise.*.name' => ['required', 'string', 'max:255'],
            'merchandise.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'wave_id.required' => 'Pilih gelombang pendaftaran terlebih dahulu.',
            'wave_id.in' => 'Gelombang yang dipilih tidak valid.',
            'course_class_id.required' => 'Pilih kelas yang akan diikuti.',
            'meeting_count.required_if' => 'Tentukan jumlah pertemuan yang ingin diambil.',
            'tata_tertib_file.required' => 'Upload tata tertib yang sudah ditandatangani.',
            'surat_pernyataan_file.required' => 'Upload surat pernyataan yang sudah ditandatangani.',
            '*.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
            '*.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $user = $request->user();
        $courseClass = CourseClass::query()->where('is_active', true)->findOrFail($validated['course_class_id']);

        if ($this->access->hasPaidPackageAccess($user, $courseClass)) {
            throw ValidationException::withMessages([
                'course_class_id' => 'Anda sudah memiliki akses paket penuh untuk kelas ini.',
            ]);
        }

        $meetingCount = (int) ($validated['meeting_count'] ?? 0);
        if ($validated['purchase_type'] === 'per_meeting') {
            $remainingCount = $this->access->getRemainingSequentialMaterials($user, $courseClass)->count();
            if ($remainingCount === 0) {
                throw ValidationException::withMessages([
                    'course_class_id' => 'Seluruh pertemuan di kelas ini sudah terbuka.',
                ]);
            }
            if ($meetingCount < 1 || $meetingCount > $remainingCount) {
                throw ValidationException::withMessages([
                    'meeting_count' => "Jumlah pertemuan harus antara 1 sampai {$remainingCount}.",
                ]);
            }
        }

        $fees = $this->access->calculateFees($courseClass, $validated['purchase_type'], $meetingCount, $user);
        $wave = $waves->get($validated['wave_id']);

        $merchandiseItems = [];
        $merchandiseAmount = 0;
        $requestedMerchandise = $validated['merchandise'] ?? [];

        if ($requestedMerchandise !== []) {
            $catalog = $this->resolveMerchandiseCatalog($this->landingContent->getPublicContent());
            $catalogByName = collect($catalog['items'] ?? [])->keyBy('name');

            foreach ($requestedMerchandise as $entry) {
                $itemName = trim((string) ($entry['name'] ?? ''));
                $qty = (int) ($entry['qty'] ?? 0);
                if ($itemName === '' || $qty < 1) {
                    continue;
                }

                $catalogItem = $catalogByName->get($itemName);
                if (! is_array($catalogItem)) {
                    throw ValidationException::withMessages([
                        'merchandise' => "Merchandise \"{$itemName}\" tidak tersedia.",
                    ]);
                }

                $unitPrice = (int) $catalogItem['price'];
                $lineSubtotal = $unitPrice * $qty;

                $merchandiseItems[] = [
                    'name' => $catalogItem['name'],
                    'price' => $unitPrice,
                    'qty' => $qty,
                    'image' => $catalogItem['image'],
                    'subtotal' => $lineSubtotal,
                ];
                $merchandiseAmount += $lineSubtotal;
            }
        }

        $tataFile = $request->file('tata_tertib_file');
        $suratFile = $request->file('surat_pernyataan_file');

        $uploadedTata = $this->mediaStorage->upload(
            $tataFile,
            "registrations/{$user->id}/documents",
            'tata_tertib_file',
        );
        $uploadedSurat = $this->mediaStorage->upload(
            $suratFile,
            "registrations/{$user->id}/documents",
            'surat_pernyataan_file',
        );

        $registration = DB::transaction(function () use (
            $user,
            $courseClass,
            $wave,
            $validated,
            $fees,
            $merchandiseItems,
            $merchandiseAmount,
            $tataFile,
            $suratFile,
            $uploadedTata,
            $uploadedSurat,
        ): CourseRegistration {
            $registration = CourseRegistration::query()->create([
                'user_id' => $user->id,
                'course_class_id' => $courseClass->id,
                'wave_id' => $wave['id'],
                'wave_name' => $wave['name'],
                'registration_number' => $this->access->generateRegistrationNumber(),
                'purchase_type' => $validated['purchase_type'],
                'meeting_count' => $fees['meeting_count'],
                'subtotal_amount' => $fees['subtotal_amount'],
                'registration_fee_amount' => $fees['registration_fee_amount'],
                'merchandise_items' => $merchandiseItems !== [] ? $merchandiseItems : null,
                'merchandise_amount' => $merchandiseAmount,
                'total_amount' => $fees['total_amount'] + $merchandiseAmount,
                'status' => 'pending_review',
                'tata_tertib_disk' => $uploadedTata['disk'],
                'tata_tertib_path' => $uploadedTata['path'],
                'tata_tertib_name' => $tataFile->getClientOriginalName(),
                'tata_tertib_status' => 'pending',
                'surat_pernyataan_disk' => $uploadedSurat['disk'],
                'surat_pernyataan_path' => $uploadedSurat['path'],
                'surat_pernyataan_name' => $suratFile->getClientOriginalName(),
                'surat_pernyataan_status' => 'pending',
            ]);

            if ($validated['purchase_type'] === 'per_meeting') {
                foreach ($fees['materials'] as $material) {
                    $registration->items()->create([
                        'course_material_id' => $material->id,
                        'unit_price' => $courseClass->per_meeting_fee,
                    ]);
                }
            }

            return $registration;
        });

        $this->landingContent->forgetCache();

        $admins = User::query()->where('role', 'admin')->get();
        Notification::send($admins, new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $courseClass->name,
            status: 'pending_review',
            title: 'Pendaftaran Baru Masuk',
            message: "{$user->name} mendaftar {$courseClass->name} ({$registration->registration_number}) dan menunggu review berkas.",
            variant: 'info',
            actionUrl: "/admin/registrations/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pendaftaran berhasil dikirim dan menunggu review admin.']);

        return redirect()->route('peserta.registrations.show', $registration);
    }

    public function show(Request $request, CourseRegistration $registration): Response
    {
        abort_unless($registration->user_id === $request->user()->id, 403);

        $registration->load([
            'courseClass:id,name,slug,category,total_meetings,registration_fee,exam_fee',
            'items.courseMaterial:id,meeting_label,title,sort_order',
            'bankAccount:id,bank_name,account_number,account_holder',
        ]);

        $bankAccounts = BankAccount::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('bank_name')
            ->get(['id', 'bank_name', 'account_number', 'account_holder', 'instructions']);

        $subtotalAmount = (int) $registration->subtotal_amount;
        $registrationFeeAmount = (int) $registration->registration_fee_amount;
        $merchandiseAmount = (int) ($registration->merchandise_amount ?? 0);
        $totalAmount = (int) $registration->total_amount;
        $classExamFee = (int) ($registration->courseClass?->exam_fee ?? 0);
        $classRegistrationFee = (int) ($registration->courseClass?->registration_fee ?? 0);

        if ($registration->purchase_type === 'package') {
            $alreadyPaidClass = $registrationFeeAmount === 0 && $classRegistrationFee > 0;
            $examFeeAmount = $alreadyPaidClass ? 0 : $classExamFee;
            $discountAmount = max(0, ($subtotalAmount + $registrationFeeAmount + $examFeeAmount + $merchandiseAmount) - $totalAmount);
        } else {
            $examFeeAmount = max(0, $totalAmount - ($subtotalAmount + $registrationFeeAmount + $merchandiseAmount));
            $discountAmount = 0;
        }

        return Inertia::render('peserta/RegistrationShow', [
            'registration' => [
                'id' => $registration->id,
                'registration_number' => $registration->registration_number,
                'wave_name' => $registration->wave_name,
                'status' => $registration->status,
                'purchase_type' => $registration->purchase_type,
                'meeting_count' => $registration->meeting_count,
                'subtotal_amount' => $registration->subtotal_amount,
                'registration_fee_amount' => $registration->registration_fee_amount,
                'exam_fee_amount' => $examFeeAmount,
                'discount_amount' => $discountAmount,
                'merchandise_items' => $registration->merchandise_items ?? [],
                'merchandise_amount' => $merchandiseAmount,
                'total_amount' => $registration->total_amount,
                'course_class' => $registration->courseClass,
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
                'admin_note' => $registration->admin_note,
                'payment' => [
                    'bank_account_id' => $registration->bank_account_id,
                    'bank_account' => $registration->bankAccount,
                    'proof_name' => $registration->payment_proof_name,
                    'proof_url' => $registration->payment_proof_path ? "/registrations/{$registration->id}/files/payment_proof" : null,
                    'sender_name' => $registration->payment_sender_name,
                    'bank_name' => $registration->payment_bank_name,
                    'transferred_at' => $registration->payment_transferred_at?->toDateString(),
                    'submitted_at' => $registration->payment_submitted_at?->toIso8601String(),
                    'verified_at' => $registration->payment_verified_at?->toIso8601String(),
                    'note' => $registration->payment_note,
                ],
                'created_at' => $registration->created_at?->toIso8601String(),
            ],
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function receipt(Request $request, CourseRegistration $registration): View
    {
        abort_unless($registration->user_id === $request->user()->id, 403);

        return $this->receiptService->render($registration, $request->query('variant') !== 'bg');
    }

    public function resubmit(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        abort_unless($registration->status === 'needs_revision', 422, 'Pendaftaran tidak sedang menunggu revisi berkas.');

        $rules = [];
        if ($registration->tata_tertib_status === 'needs_revision') {
            $rules['tata_tertib_file'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        }
        if ($registration->surat_pernyataan_status === 'needs_revision') {
            $rules['surat_pernyataan_file'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        }

        $request->validate($rules, [
            '*.required' => 'Upload ulang berkas yang diminta koreksi.',
            '*.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
            '*.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $user = $request->user();
        $updates = ['status' => 'pending_review'];

        if ($request->hasFile('tata_tertib_file')) {
            $file = $request->file('tata_tertib_file');
            $uploaded = $this->mediaStorage->upload($file, "registrations/{$user->id}/documents", 'tata_tertib_file');
            $this->mediaStorage->delete($registration->tata_tertib_disk, $registration->tata_tertib_path);
            $updates['tata_tertib_disk'] = $uploaded['disk'];
            $updates['tata_tertib_path'] = $uploaded['path'];
            $updates['tata_tertib_name'] = $file->getClientOriginalName();
            $updates['tata_tertib_status'] = 'pending';
            $updates['tata_tertib_note'] = null;
        }

        if ($request->hasFile('surat_pernyataan_file')) {
            $file = $request->file('surat_pernyataan_file');
            $uploaded = $this->mediaStorage->upload($file, "registrations/{$user->id}/documents", 'surat_pernyataan_file');
            $this->mediaStorage->delete($registration->surat_pernyataan_disk, $registration->surat_pernyataan_path);
            $updates['surat_pernyataan_disk'] = $uploaded['disk'];
            $updates['surat_pernyataan_path'] = $uploaded['path'];
            $updates['surat_pernyataan_name'] = $file->getClientOriginalName();
            $updates['surat_pernyataan_status'] = 'pending';
            $updates['surat_pernyataan_note'] = null;
        }

        $registration->update($updates);
        $registration->loadMissing('courseClass:id,name');

        $admins = User::query()->where('role', 'admin')->get();
        Notification::send($admins, new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'pending_review',
            title: 'Revisi Berkas Diupload',
            message: "{$user->name} mengupload ulang berkas {$registration->registration_number} dan menunggu review.",
            variant: 'info',
            actionUrl: "/admin/registrations/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Berkas revisi berhasil diupload ulang dan menunggu review admin.']);

        return back();
    }

    public function uploadPayment(Request $request, CourseRegistration $registration): RedirectResponse
    {
        abort_unless($registration->user_id === $request->user()->id, 403);
        abort_unless($registration->status === 'awaiting_payment', 422, 'Pendaftaran belum siap untuk konfirmasi pembayaran.');

        $validated = $request->validate([
            'bank_account_id' => ['required', 'uuid', Rule::exists('bank_accounts', 'id')->where('is_active', true)],
            'payment_sender_name' => ['required', 'string', 'max:255'],
            'payment_bank_name' => ['required', 'string', 'max:100'],
            'payment_transferred_at' => ['required', 'date'],
            'payment_proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'bank_account_id.required' => 'Pilih rekening tujuan transfer.',
            'payment_sender_name.required' => 'Nama pengirim wajib diisi.',
            'payment_bank_name.required' => 'Nama bank pengirim wajib diisi.',
            'payment_transferred_at.required' => 'Tanggal transfer wajib diisi.',
            'payment_proof_file.required' => 'Upload bukti transfer terlebih dahulu.',
            'payment_proof_file.mimes' => 'Format bukti transfer harus PDF, JPG, JPEG, atau PNG.',
            'payment_proof_file.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);

        $user = $request->user();
        $file = $request->file('payment_proof_file');
        $uploaded = $this->mediaStorage->upload($file, "registrations/{$user->id}/payments", 'payment_proof_file');
        $this->mediaStorage->delete($registration->payment_proof_disk, $registration->payment_proof_path);

        $registration->update([
            'bank_account_id' => $validated['bank_account_id'],
            'payment_sender_name' => $validated['payment_sender_name'],
            'payment_bank_name' => $validated['payment_bank_name'],
            'payment_transferred_at' => $validated['payment_transferred_at'],
            'payment_proof_disk' => $uploaded['disk'],
            'payment_proof_path' => $uploaded['path'],
            'payment_proof_name' => $file->getClientOriginalName(),
            'payment_submitted_at' => now(),
            'payment_note' => null,
            'status' => 'payment_verification',
        ]);

        $registration->loadMissing('courseClass:id,name');
        $admins = User::query()->where('role', 'admin')->get();
        Notification::send($admins, new RegistrationStatusNotification(
            registrationId: $registration->id,
            registrationNumber: $registration->registration_number,
            className: $registration->courseClass?->name ?? 'Kelas',
            status: 'payment_verification',
            title: 'Bukti Pembayaran Diupload',
            message: "{$user->name} mengupload bukti transfer {$registration->registration_number} dan menunggu verifikasi.",
            variant: 'info',
            actionUrl: "/admin/registrations/{$registration->id}",
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bukti transfer berhasil diupload dan menunggu verifikasi admin.']);

        return back();
    }

    /**
     * @return array<int, array{id: string, name: string, status: string, period: string, quotaNote: string}>
     */
    private function availableWaves(): array
    {
        $waves = $this->landingContent->getPublicContent()['sections']['waves']['payload'] ?? [];

        return collect($waves)
            ->filter(fn ($w) => is_array($w) && ! empty($w['id']) && ! empty($w['name']))
            ->map(fn (array $w) => [
                'id' => (string) $w['id'],
                'name' => (string) $w['name'],
                'status' => (string) ($w['status'] ?? ''),
                'period' => (string) ($w['period'] ?? ''),
                'quotaNote' => (string) ($w['quotaNote'] ?? ''),
            ])
            ->values()
            ->all();
    }
}
