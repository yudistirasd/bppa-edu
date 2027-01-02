<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->date('attendance_date')->nullable()->after('user_id');
            $table->timestamp('checked_out_at')->nullable()->after('checked_in_at');
            $table->foreignUuid('checkout_token_id')->nullable()->after('attendance_token_id')->constrained('attendance_tokens')->nullOnDelete();
            $table->foreignUuid('checkout_scanned_by')->nullable()->after('scanned_by')->constrained('users')->nullOnDelete();
            $table->timestamp('checkout_parent_notified_at')->nullable()->after('parent_notified_at');
        });

        DB::table('attendances')
            ->whereNull('attendance_date')
            ->update(['attendance_date' => DB::raw('DATE(checked_in_at)')]);

        Schema::table('attendances', function (Blueprint $table): void {
            $table->unique(['user_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'attendance_date']);
            $table->dropConstrainedForeignId('checkout_token_id');
            $table->dropConstrainedForeignId('checkout_scanned_by');
            $table->dropColumn(['attendance_date', 'checked_out_at', 'checkout_parent_notified_at']);
        });
    }
};
