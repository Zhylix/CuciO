<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sheet_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('job_name');
            $table->string('tab_name')->nullable();
            $table->string('action', 40); // append, upsert, rebuild, summary
            $table->string('status', 20)->default('pending'); // pending, success, failed, skipped
            $table->unsignedInteger('rows_affected')->default(0);
            $table->text('error_message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('tab_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_sync_logs');
    }
};
