<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\Expense;
use App\Observers\Concerns\DispatchesSheetSync;

class ExpenseObserver
{
    use DispatchesSheetSync;

    public function saved(Expense $expense): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $expense,
            'upsert',
            config('sheets.tabs.expenses', 'Expenses')
        );
    }

    public function deleted(Expense $expense): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $expense,
            'delete',
            config('sheets.tabs.expenses', 'Expenses')
        );
    }
}
