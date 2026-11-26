<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['transactions', 'expenses', 'inventory_purchases', 'inventory_usages', 'inventory_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedInteger('sheet_row_id')->nullable()->index();
            });
        }

        Schema::table('sheet_sync_logs', function (Blueprint $table) {
            $table->unsignedInteger('retry_count')->default(0)->after('rows_affected');
        });
    }

    public function down(): void
    {
        Schema::table('sheet_sync_logs', function (Blueprint $table) {
            $table->dropColumn('retry_count');
        });

        foreach (['transactions', 'expenses', 'inventory_purchases', 'inventory_usages', 'inventory_items'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('sheet_row_id');
            });
        }
    }
};
