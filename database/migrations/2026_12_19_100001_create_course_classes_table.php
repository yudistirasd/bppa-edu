<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_classes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category');
            $table->unsignedSmallInteger('total_meetings');
            $table->unsignedInteger('package_fee');
            $table->unsignedInteger('per_meeting_fee');
            $table->unsignedInteger('registration_fee')->default(100000);
            $table->string('package_discount_note')->nullable();
            $table->boolean('is_recommended_package')->default(false);
            $table->unsignedSmallInteger('quota')->default(20);
            $table->string('passing_score')->default('Nilai min. 80');
            $table->boolean('has_final_project')->default(false);
            $table->text('final_project_brief')->nullable();
            $table->text('summary');
            $table->json('outputs');
            $table->json('graduation_documents');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_classes');
    }
};
