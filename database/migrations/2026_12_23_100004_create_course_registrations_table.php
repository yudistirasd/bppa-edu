<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_registrations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->restrictOnDelete();
            $table->string('wave_id');
            $table->string('wave_name');
            $table->string('registration_number')->unique();
            $table->string('purchase_type', 20);
            $table->unsignedSmallInteger('meeting_count')->nullable();
            $table->unsignedInteger('subtotal_amount');
            $table->unsignedInteger('registration_fee_amount')->default(0);
            $table->unsignedInteger('total_amount');
            $table->string('status', 30)->default('pending_review')->index();

            $table->string('tata_tertib_disk')->nullable();
            $table->string('tata_tertib_path')->nullable();
            $table->string('tata_tertib_name')->nullable();
            $table->string('tata_tertib_status', 20)->default('pending');
            $table->text('tata_tertib_note')->nullable();

            $table->string('surat_pernyataan_disk')->nullable();
            $table->string('surat_pernyataan_path')->nullable();
            $table->string('surat_pernyataan_name')->nullable();
            $table->string('surat_pernyataan_status', 20)->default('pending');
            $table->text('surat_pernyataan_note')->nullable();

            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();

            $table->foreignUuid('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('payment_proof_disk')->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->string('payment_proof_name')->nullable();
            $table->string('payment_sender_name')->nullable();
            $table->string('payment_bank_name')->nullable();
            $table->date('payment_transferred_at')->nullable();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->foreignUuid('payment_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('payment_verified_at')->nullable();
            $table->text('payment_note')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_registrations');
    }
};
