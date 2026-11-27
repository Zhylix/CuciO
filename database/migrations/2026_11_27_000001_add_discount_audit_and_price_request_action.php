<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('discount_reason', 500)->nullable()->after('discount_amount');
            $table->foreignId('discount_approved_by')->nullable()->after('discount_reason')->constrained('users')->nullOnDelete();
        });

        Schema::table('service_price_requests', function (Blueprint $table) {
            $table->string('action', 30)->default('update_price')->after('vehicle_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('service_price_requests', function (Blueprint $table) {
            $table->dropColumn('action');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_approved_by');
            $table->dropColumn('discount_reason');
        });
    }
};
