<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedBigInteger('commission_amount')->default(0)->after('subtotal');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->boolean('is_commission_payout')->default(false)->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('is_commission_payout');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('commission_amount');
        });
    }
};
