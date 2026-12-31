<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_registrations', function (Blueprint $table): void {
            $table->json('merchandise_items')->nullable()->after('registration_fee_amount');
            $table->unsignedInteger('merchandise_amount')->default(0)->after('merchandise_items');
        });
    }

    public function down(): void
    {
        Schema::table('course_registrations', function (Blueprint $table): void {
            $table->dropColumn(['merchandise_items', 'merchandise_amount']);
        });
    }
};
