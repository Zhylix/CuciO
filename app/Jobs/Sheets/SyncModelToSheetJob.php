<?php

namespace App\Jobs\Sheets;

use App\Services\Sheets\SheetsSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncModelToSheetJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        public readonly string $modelClass,
        public readonly int $modelId,
        public readonly string $action = 'upsert'
    ) {}

    public function handle(SheetsSyncService $syncService): void
    {
        $query = $this->modelClass::query();
        if (method_exists($this->modelClass, 'withTrashed')) {
            $query->withTrashed();
        }

        $model = $query->find($this->modelId);
        if (! $model) {
            return;
        }

        $retryCount = max(0, $this->attempts() - 1);

        $syncService->syncModel($model, $this->action, $retryCount, self::class);
    }
}
