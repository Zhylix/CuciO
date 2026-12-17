<?php

namespace App\Observers\Concerns;

use App\Models\SheetSyncLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

trait DispatchesSheetSync
{
    protected function safeDispatch(string $jobClass, string $tabName): void
    {
        try {
            if (config('sheets.immediate', true)) {
                DB::afterCommit(function () use ($jobClass, $tabName): void {
                    try {
                        if (app()->runningInConsole()) {
                            $jobClass::dispatchSync();
                        } else {
                            $jobClass::dispatchAfterResponse();
                        }
                    } catch (Throwable $e) {
                        $this->logDispatchFailure($jobClass, $tabName, $e);
                    }
                });

                return;
            }

            $delay = now()->addSeconds((int) config('sheets.debounce_seconds', 8));
            $queue = (string) config('sheets.queue', 'sheets');

            $jobClass::dispatch()
                ->delay($delay)
                ->onQueue($queue)
                ->afterCommit();
        } catch (Throwable $e) {
            $this->logDispatchFailure($jobClass, $tabName, $e);
        }
    }

    protected function safeDispatchModel(string $jobClass, Model $model, string $action, string $tabName): void
    {
        try {
            if (config('sheets.immediate', true)) {
                $modelClass = $model::class;
                $modelId = (int) $model->getKey();

                DB::afterCommit(function () use ($jobClass, $modelClass, $modelId, $action, $tabName): void {
                    try {
                        if (app()->runningInConsole()) {
                            $jobClass::dispatchSync($modelClass, $modelId, $action);
                        } else {
                            $jobClass::dispatchAfterResponse($modelClass, $modelId, $action);
                        }
                    } catch (Throwable $e) {
                        $this->logDispatchFailure($jobClass, $tabName, $e);
                    }
                });

                return;
            }

            $delay = now()->addSeconds((int) config('sheets.debounce_seconds', 8));
            $queue = (string) config('sheets.queue', 'sheets');

            $jobClass::dispatch($model::class, (int) $model->getKey(), $action)
                ->delay($delay)
                ->onQueue($queue)
                ->afterCommit();
        } catch (Throwable $e) {
            $this->logDispatchFailure($jobClass, $tabName, $e);
        }
    }

    private function logDispatchFailure(string $jobClass, string $tabName, Throwable $e): void
    {
        Log::error("Failed to dispatch {$jobClass}: {$e->getMessage()}");

        try {
            SheetSyncLog::create([
                'job_name' => $jobClass,
                'tab_name' => $tabName,
                'action' => 'dispatch',
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        } catch (Throwable) {
            // Never break primary MySQL transaction
        }
    }
}
