<?php

use App\Jobs\Sheets\RebuildSheetsJob;
use App\Jobs\Sheets\SyncSheetsSummaryJob;
use Illuminate\Support\Facades\Schedule;

Schedule::command('backup:run --only-db')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('backup:clean')
    ->dailyAt('01:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SyncSheetsSummaryJob(), (string) config('sheets.queue', 'sheets'))
    ->hourly()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SyncSheetsSummaryJob(), (string) config('sheets.queue', 'sheets'))
    ->dailyAt('23:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new RebuildSheetsJob(), (string) config('sheets.queue', 'sheets'))
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
