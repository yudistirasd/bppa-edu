<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_registration_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_registration_id')->constrained('course_registrations')->cascadeOnDelete();
            $table->foreignUuid('course_material_id')->constrained('course_materials')->restrictOnDelete();
            $table->unsignedInteger('unit_price');
            $table->timestamps();

            $table->unique(['course_registration_id', 'course_material_id'], 'reg_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_registration_items');
    }
};
