<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->index('transaction_at', 'transactions_transaction_at_index');
            $table->index(['wash_status', 'payment_status'], 'transactions_wash_payment_status_index');
        });

        Schema::table('service_price_requests', function (Blueprint $table): void {
            $table->index(['status', 'created_at'], 'service_price_requests_status_created_at_index');
        });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->index('created_at', 'activity_log_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex('transactions_transaction_at_index');
            $table->dropIndex('transactions_wash_payment_status_index');
        });

        Schema::table('service_price_requests', function (Blueprint $table): void {
            $table->dropIndex('service_price_requests_status_created_at_index');
        });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->dropIndex('activity_log_created_at_index');
        });
    }
};
