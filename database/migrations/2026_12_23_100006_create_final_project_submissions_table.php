<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_project_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignUuid('course_material_id')->nullable()->constrained('course_materials')->nullOnDelete();
            $table->string('file_disk');
            $table->string('file_path');
            $table->string('file_name');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->string('score')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_project_submissions');
    }
};
