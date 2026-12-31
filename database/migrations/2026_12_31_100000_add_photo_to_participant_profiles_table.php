<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participant_profiles', function (Blueprint $table): void {
            $table->string('photo_disk', 32)->nullable()->after('address');
            $table->string('photo_path')->nullable()->after('photo_disk');
        });
    }

    public function down(): void
    {
        Schema::table('participant_profiles', function (Blueprint $table): void {
            $table->dropColumn(['photo_disk', 'photo_path']);
        });
    }
};
