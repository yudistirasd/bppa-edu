<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\CourseClass;
use App\Models\CourseMaterial;
use App\Models\CourseRegistration;
use App\Models\FinalProjectSubmission;
use App\Models\ParticipantCertificate;
use App\Models\ParticipantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.default' => 's3']);
        Storage::fake('s3');
    }

    public function test_participant_code_increments_only_for_peserta_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $peserta1 = User::factory()->create(['role' => 'peserta']);
        $admin2 = User::factory()->create(['role' => 'admin']);
        $peserta2 = User::factory()->create(['role' => 'peserta']);

        $admin->refresh();
        $admin2->refresh();
        $peserta1->refresh();
        $peserta2->refresh();

        $this->assertNull($admin->participant_code);
        $this->assertNull($admin2->participant_code);
        $this->assertSame('000001', $peserta1->participant_code);
        $this->assertSame('000002', $peserta2->participant_code);
    }

    public function test_incomplete_profile_redirects_to_profile_page(): void
    {
        $peserta = User::factory()->create(['role' => 'peserta']);

        $response = $this->actingAs($peserta)->get('/peserta/pendaftaran/baru');

        $response->assertRedirect('/peserta/profil');
    }

    public function test_full_registration_review_payment_and_access_locking_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $peserta = User::factory()->create(['role' => 'peserta']);
        $otherPeserta = User::factory()->create(['role' => 'peserta']);

        $this->completeProfile($peserta);
        $this->completeProfile($otherPeserta);

        $courseClass = CourseClass::query()->create([
            'slug' => 'iot-dasar',
            'name' => 'IoT Dasar',
            'category' => 'Hardware',
            'total_meetings' => 3,
            'package_fee' => 300000,
            'per_meeting_fee' => 125000,
            'registration_fee' => 100000,
            'quota' => 20,
            'summary' => 'Belajar IoT dari nol.',
            'outputs' => ['Prototype IoT'],
            'graduation_documents' => ['Sertifikat'],
            'is_active' => true,
        ]);

        $m1 = CourseMaterial::query()->create([
            'course_class_id' => $courseClass->id,
            'meeting_label' => 'Pertemuan 1',
            'title' => 'Pengenalan',
            'targets' => ['Kenal komponen'],
            'deliverable' => 'Checklist alat',
            'material_file_disk' => 's3',
            'material_file_path' => 'materials/iot-dasar/m1.pdf',
            'material_file_name' => 'm1.pdf',
            'sort_order' => 1,
        ]);
        Storage::disk('s3')->put('materials/iot-dasar/m1.pdf', 'm1');

        $m2 = CourseMaterial::query()->create([
            'course_class_id' => $courseClass->id,
            'meeting_label' => 'Pertemuan 2',
            'title' => 'Sensor',
            'targets' => ['Baca sensor'],
            'deliverable' => 'Rangkaian sensor',
            'material_file_disk' => 's3',
            'material_file_path' => 'materials/iot-dasar/m2.pdf',
            'material_file_name' => 'm2.pdf',
            'sort_order' => 2,
        ]);
        Storage::disk('s3')->put('materials/iot-dasar/m2.pdf', 'm2');

        $m3 = CourseMaterial::query()->create([
            'course_class_id' => $courseClass->id,
            'meeting_label' => 'Pertemuan 3',
            'title' => 'Proyek Akhir',
            'targets' => ['Integrasi'],
            'deliverable' => 'Prototype',
            'material_file_disk' => 's3',
            'material_file_path' => 'materials/iot-dasar/m3.pdf',
            'material_file_name' => 'm3.pdf',
            'is_final_project' => true,
            'sort_order' => 3,
        ]);
        Storage::disk('s3')->put('materials/iot-dasar/m3.pdf', 'm3');

        $bank = BankAccount::query()->create([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'BBP Academy',
            'is_active' => true,
        ]);

        // First registration: per_meeting with count=2 should pick m1 and m2 sequentially and charge registration_fee once.
        $registrationResponse = $this->actingAs($peserta)->post('/peserta/pendaftaran', [
            'wave_id' => 'gelombang-1',
            'course_class_id' => $courseClass->id,
            'purchase_type' => 'per_meeting',
            'meeting_count' => 2,
            'tata_tertib_file' => UploadedFile::fake()->create('tata.pdf', 100, 'application/pdf'),
            'surat_pernyataan_file' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ]);
        $registrationResponse->assertSessionHasNoErrors()->assertRedirect();

        $registration = CourseRegistration::query()->firstOrFail();
        $this->assertSame('gelombang-1', $registration->wave_id);
        $this->assertSame('pending_review', $registration->status);
        $this->assertSame(250000, $registration->subtotal_amount);
        $this->assertSame(100000, $registration->registration_fee_amount);
        $this->assertSame(350000, $registration->total_amount);
        $this->assertSame('s3', $registration->tata_tertib_disk);
        $this->assertSame([$m1->id, $m2->id], $registration->items()->pluck('course_material_id')->all());
        Storage::disk('s3')->assertExists($registration->tata_tertib_path);
        Storage::disk('s3')->assertExists($registration->surat_pernyataan_path);

        // Private file download blocked for other peserta.
        $this->actingAs($otherPeserta)
            ->get("/registrations/{$registration->id}/files/tata_tertib")
            ->assertForbidden();

        // Material locked before paid.
        $this->actingAs($peserta)->get("/peserta/materi/{$m1->id}/download/material")->assertForbidden();

        // Admin requests revision on tata_tertib.
        $this->actingAs($admin)->post("/admin/registrations/{$registration->id}/request-revision", [
            'revise_tata_tertib' => true,
            'tata_tertib_note' => 'Tanda tangan belum jelas',
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame('needs_revision', $registration->status);
        $this->assertSame('needs_revision', $registration->tata_tertib_status);
        $this->assertSame('approved', $registration->surat_pernyataan_status);

        // Peserta resubmits revised document.
        $this->actingAs($peserta)->post("/peserta/pendaftaran/{$registration->id}/resubmit", [
            'tata_tertib_file' => UploadedFile::fake()->create('tata-rev.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame('pending_review', $registration->status);
        $this->assertSame('pending', $registration->tata_tertib_status);

        // Admin approves documents.
        $this->actingAs($admin)->post("/admin/registrations/{$registration->id}/approve-documents")->assertRedirect();
        $this->assertSame('awaiting_payment', $registration->fresh()->status);

        // Peserta uploads payment proof to R2.
        $this->actingAs($peserta)->post("/peserta/pendaftaran/{$registration->id}/payment", [
            'bank_account_id' => $bank->id,
            'payment_sender_name' => 'Wali Murid',
            'payment_bank_name' => 'BCA',
            'payment_transferred_at' => now()->toDateString(),
            'payment_proof_file' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $registration->refresh();
        $this->assertSame('payment_verification', $registration->status);
        Storage::disk('s3')->assertExists($registration->payment_proof_path);

        // Admin verifies payment -> paid.
        $this->actingAs($admin)->post("/admin/registrations/{$registration->id}/verify-payment")->assertRedirect();
        $this->assertSame('paid', $registration->fresh()->status);

        // m1 and m2 unlocked, m3 remains locked.
        $this->actingAs($peserta)->get("/peserta/materi/{$m1->id}/download/material")->assertOk();
        $this->actingAs($peserta)->get("/peserta/materi/{$m2->id}/download/material")->assertOk();
        $this->actingAs($peserta)->get("/peserta/materi/{$m3->id}/download/material")->assertForbidden();

        // Second registration: registration_fee must be 0 and sequential pick starts at m3.
        $this->actingAs($peserta)->post('/peserta/pendaftaran', [
            'wave_id' => 'gelombang-1',
            'course_class_id' => $courseClass->id,
            'purchase_type' => 'per_meeting',
            'meeting_count' => 1,
            'tata_tertib_file' => UploadedFile::fake()->create('tata2.pdf', 100, 'application/pdf'),
            'surat_pernyataan_file' => UploadedFile::fake()->create('surat2.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $secondReg = CourseRegistration::query()->where('id', '!=', $registration->id)->firstOrFail();
        $this->assertSame(0, $secondReg->registration_fee_amount);
        $this->assertSame(125000, $secondReg->total_amount);
        $this->assertSame([$m3->id], $secondReg->items()->pluck('course_material_id')->all());

        // Peserta uploads final project to R2 and admin reviews it.
        $this->actingAs($peserta)->post("/peserta/kelas/{$courseClass->id}/tugas-akhir", [
            'final_project_file' => UploadedFile::fake()->create('proyek.pdf', 200, 'application/pdf'),
            'note' => 'Sudah selesai',
        ])->assertRedirect();

        $submission = FinalProjectSubmission::query()->firstOrFail();
        Storage::disk('s3')->assertExists($submission->file_path);

        $this->actingAs($admin)->post("/admin/final-projects/{$submission->id}/review", [
            'status' => 'approved',
            'score' => '95',
            'feedback' => 'Sangat baik',
        ])->assertRedirect();
        $this->assertSame('approved', $submission->fresh()->status);

        // Admin issues certificate and transcript to R2; peserta can download, others forbidden.
        $this->actingAs($admin)->post('/admin/certificates', [
            'user_id' => $peserta->id,
            'course_class_id' => $courseClass->id,
            'document_type' => 'certificate',
            'document_number' => 'CERT-001',
            'document_file' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $cert = ParticipantCertificate::query()->firstOrFail();
        Storage::disk('s3')->assertExists($cert->file_path);
        $this->actingAs($peserta)->get("/certificates/{$cert->id}/download")->assertOk();
        $this->actingAs($otherPeserta)->get("/certificates/{$cert->id}/download")->assertForbidden();
    }

    private function completeProfile(User $user): void
    {
        ParticipantProfile::query()->create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'father_name' => 'Ayah',
            'mother_name' => 'Ibu',
            'parent_phone' => '081234567890',
            'participant_phone' => '081234567891',
            'address' => 'Jl. Pendidikan No. 1',
            'completed_at' => now(),
        ]);
    }
}
