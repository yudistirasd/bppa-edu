<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_materials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->string('meeting_label');
            $table->string('title');
            $table->json('targets');
            $table->string('deliverable');
            $table->string('material_file_disk')->nullable();
            $table->string('material_file_path')->nullable();
            $table->string('material_file_name')->nullable();
            $table->boolean('has_assignment')->default(false);
            $table->text('assignment_instruction')->nullable();
            $table->string('assignment_file_path')->nullable();
            $table->string('assignment_file_name')->nullable();
            $table->boolean('is_final_project')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_materials');
    }
};
