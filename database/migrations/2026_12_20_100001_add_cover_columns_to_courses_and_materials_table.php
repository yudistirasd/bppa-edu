<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_classes', function (Blueprint $table): void {
            $table->string('cover_disk')->nullable()->after('summary');
            $table->string('cover_path')->nullable()->after('cover_disk');
            $table->string('cover_url')->nullable()->after('cover_path');
        });

        Schema::table('course_materials', function (Blueprint $table): void {
            $table->string('cover_disk')->nullable()->after('deliverable');
            $table->string('cover_path')->nullable()->after('cover_disk');
            $table->string('cover_url')->nullable()->after('cover_path');
        });
    }

    public function down(): void
    {
        Schema::table('course_classes', function (Blueprint $table): void {
            $table->dropColumn(['cover_disk', 'cover_path', 'cover_url']);
        });

        Schema::table('course_materials', function (Blueprint $table): void {
            $table->dropColumn(['cover_disk', 'cover_path', 'cover_url']);
        });
    }
};
