<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Check and deduplicate existing invoice_number values (including soft-deleted rows)
        $duplicates = DB::table('transactions')
            ->select('invoice_number', DB::raw('COUNT(*) as total'))
            ->groupBy('invoice_number')
            ->having('total', '>', 1)
            ->pluck('invoice_number');

        foreach ($duplicates as $duplicateInvoice) {
            $rows = DB::table('transactions')
                ->where('invoice_number', $duplicateInvoice)
                ->orderBy('id')
                ->get(['id', 'invoice_number']);

            foreach ($rows->slice(1)->values() as $index => $row) {
                $suffixIndex = $index + 1;
                $newInvoice = sprintf('%s-DUP%d', $row->invoice_number, $suffixIndex);

                while (DB::table('transactions')->where('invoice_number', $newInvoice)->exists()) {
                    $suffixIndex++;
                    $newInvoice = sprintf('%s-DUP%d', $row->invoice_number, $suffixIndex);
                }

                DB::table('transactions')
                    ->where('id', $row->id)
                    ->update(['invoice_number' => $newInvoice]);

                Log::warning('Duplicate invoice_number resolved during migration', [
                    'transaction_id' => $row->id,
                    'old_invoice_number' => $row->invoice_number,
                    'new_invoice_number' => $newInvoice,
                ]);
            }
        }

        // 2. Ensure UNIQUE index exists on transactions.invoice_number (covers soft-deleted rows too)
        $hasUniqueIndex = collect(Schema::getIndexes('transactions'))
            ->contains(fn (array $index): bool => ($index['unique'] ?? false) === true && ($index['columns'] ?? []) === ['invoice_number']);

        if (! $hasUniqueIndex) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unique('invoice_number', 'transactions_invoice_number_unique');
            });
        }

        // 3. Create atomic invoice_sequences table
        if (! Schema::hasTable('invoice_sequences')) {
            Schema::create('invoice_sequences', function (Blueprint $table) {
                $table->date('date')->primary();
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
            });
        }

        // 4. Seed current max sequence per business date (Asia/Jakarta) from existing transactions
        $existingInvoices = DB::table('transactions')
            ->select(['invoice_number', 'transaction_at'])
            ->get();

        $maxByDate = [];
        foreach ($existingInvoices as $tx) {
            if (preg_match('/^INV-(\d{4})(\d{2})(\d{2})-(\d+)$/', (string) $tx->invoice_number, $matches)) {
                $dateKey = sprintf('%s-%s-%s', $matches[1], $matches[2], $matches[3]);
                $seq = (int) $matches[4];
            } elseif ($tx->transaction_at) {
                $dateKey = Carbon::parse($tx->transaction_at)->timezone('Asia/Jakarta')->toDateString();
                $seq = 0;
            } else {
                continue;
            }

            $maxByDate[$dateKey] = max($maxByDate[$dateKey] ?? 0, $seq);
        }

        $now = now();
        foreach ($maxByDate as $dateKey => $maxSeq) {
            if ($maxSeq <= 0) {
                continue;
            }

            DB::table('invoice_sequences')->updateOrInsert(
                ['date' => $dateKey],
                ['last_number' => $maxSeq, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_sequences');
    }
};
