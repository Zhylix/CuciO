<?php

namespace App\Console\Commands;

use App\Models\Expense;
use App\Support\Currency;
use Illuminate\Console\Command;

class ReviewCommissionExpenseCandidates extends Command
{
    protected $signature = 'expenses:review-commission-candidates {--from=} {--to=} {--apply}';

    protected $description = 'Tampilkan kandidat pengeluaran pembayaran komisi/gaji yang belum ditandai is_commission_payout (read-only secara default)';

    public function handle(): int
    {
        $from = $this->option('from');
        $to = $this->option('to');
        $apply = (bool) $this->option('apply');

        $candidates = Expense::with('expenseCategory')
            ->where('is_commission_payout', false)
            ->when($from, fn ($q) => $q->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('expense_date', '<=', $to))
            ->where(function ($q): void {
                $q->whereRaw('LOWER(category) LIKE ?', ['%salary%'])
                    ->orWhereRaw('LOWER(category) LIKE ?', ['%commission%'])
                    ->orWhereRaw('LOWER(description) LIKE ?', ['%komisi%'])
                    ->orWhereRaw('LOWER(description) LIKE ?', ['%gaji%'])
                    ->orWhereRaw('LOWER(description) LIKE ?', ['%bon washer%'])
                    ->orWhereHas('expenseCategory', function ($catQ): void {
                        $catQ->whereRaw('LOWER(code) LIKE ?', ['%salary%'])
                            ->orWhereRaw('LOWER(code) LIKE ?', ['%commission%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%salary%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%commission%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%komisi%'])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%gaji%']);
                    });
            })
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            $this->info('Tidak ditemukan kandidat pengeluaran komisi/gaji yang belum ditandai.');

            return self::SUCCESS;
        }

        $rows = $candidates->map(fn (Expense $e): array => [
            $e->id,
            $e->expense_date?->format('Y-m-d') ?? '-',
            $e->expenseCategory?->name ?? $e->category,
            $e->description,
            Currency::idr($e->amount),
        ])->all();

        $this->table(['ID', 'Tanggal', 'Kategori', 'Deskripsi', 'Nominal'], $rows);

        if (! $apply) {
            $this->info("Mode read-only: ditemukan {$candidates->count()} kandidat. Jalankan dengan --apply untuk konfirmasi per baris.");

            return self::SUCCESS;
        }

        $updated = 0;
        foreach ($candidates as $expense) {
            $label = sprintf(
                'Tandai pengeluaran #%d (%s | %s) sebagai is_commission_payout?',
                $expense->id,
                $expense->description,
                Currency::idr($expense->amount)
            );

            if ($this->confirm($label, false)) {
                $expense->update(['is_commission_payout' => true]);
                $updated++;
            }
        }

        $this->info("Selesai: {$updated} pengeluaran ditandai sebagai is_commission_payout.");

        return self::SUCCESS;
    }
}
