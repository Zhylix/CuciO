<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Support\Currency;
use Illuminate\Console\Command;

class ReportUnpaidCompletedTransactions extends Command
{
    protected $signature = 'transactions:report-unpaid-completed';

    protected $description = 'List completed transactions that are still marked as unpaid (read-only)';

    public function handle(): int
    {
        $transactions = Transaction::with(['cashier', 'customer'])
            ->where('wash_status', 'completed')
            ->where('payment_status', 'unpaid')
            ->orderBy('transaction_at')
            ->get();

        if ($transactions->isEmpty()) {
            $this->info('No completed & unpaid transactions found.');

            return self::SUCCESS;
        }

        $rows = $transactions->map(fn (Transaction $tx): array => [
            $tx->id,
            $tx->invoice_number,
            $tx->transaction_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
            $tx->plate_number,
            $tx->customer?->name ?? $tx->customer_name ?? 'Walk-in',
            Currency::idr($tx->total_amount),
            $tx->cashier?->name ?? '-',
        ])->all();

        $this->table(
            ['ID', 'Invoice', 'Date (WIB)', 'Plate', 'Customer', 'Total', 'Cashier'],
            $rows
        );

        $totalAmount = (int) $transactions->sum('total_amount');
        $this->warn(sprintf(
            'Found %d completed & unpaid transaction(s) totaling %s.',
            $transactions->count(),
            Currency::idr($totalAmount)
        ));

        return self::SUCCESS;
    }
}
