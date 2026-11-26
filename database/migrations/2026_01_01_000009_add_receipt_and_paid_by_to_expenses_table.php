<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('paid_by', 100)->nullable()->after('payment_method');
            $table->string('receipt_path')->nullable()->after('paid_by');
            $table->string('reference_type')->nullable()->after('receipt_path');
            $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');

            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['reference_type', 'reference_id']);
            $table->dropColumn(['paid_by', 'receipt_path', 'reference_type', 'reference_id']);
        });
    }
};
