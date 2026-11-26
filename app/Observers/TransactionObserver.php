<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\Transaction;
use App\Observers\Concerns\DispatchesSheetSync;

class TransactionObserver
{
    use DispatchesSheetSync;

    public function saved(Transaction $transaction): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $transaction,
            'upsert',
            config('sheets.tabs.income', 'Income')
        );
    }

    public function deleted(Transaction $transaction): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $transaction,
            'delete',
            config('sheets.tabs.income', 'Income')
        );
    }
}
