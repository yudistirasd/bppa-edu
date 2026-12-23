<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_classes', function (Blueprint $table): void {
            $table->unsignedInteger('exam_fee')->default(0)->after('registration_fee');
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('exam_fee');
        });
    }

    public function down(): void
    {
        Schema::table('course_classes', function (Blueprint $table): void {
            $table->dropColumn(['exam_fee', 'discount_percent']);
        });
    }
};
