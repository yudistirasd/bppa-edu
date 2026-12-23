<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('final_project_submissions', function (Blueprint $table): void {
            $table->string('submission_type', 20)->default('final_project')->after('course_material_id');
        });
    }

    public function down(): void
    {
        Schema::table('final_project_submissions', function (Blueprint $table): void {
            $table->dropColumn('submission_type');
        });
    }
};
