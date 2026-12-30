<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('category', 50)->default('lainnya');
            $table->unsignedBigInteger('last_modified_at')->nullable();
            $table->timestamps();

            $table->unique(['disk', 'path']);
            $table->index(['disk', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
