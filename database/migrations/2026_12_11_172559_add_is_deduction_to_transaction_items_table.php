<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table): void {
            $table->boolean('is_deduction')->default(false)->after('service_name');
            $table->bigInteger('unit_price')->change();
            $table->bigInteger('subtotal')->change();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table): void {
            $table->dropColumn('is_deduction');
            $table->unsignedBigInteger('unit_price')->change();
            $table->unsignedBigInteger('subtotal')->change();
        });
    }
};
