<?php

namespace App\Http\Controllers;

use App\Jobs\Sheets\RebuildSheetsJob;
use App\Jobs\Sheets\SyncSheetsSummaryJob;
use App\Models\SheetSyncLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SyncStatusController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        $logs = SheetSyncLog::latest()->paginate(25);
        $failedJobs = DB::table('failed_jobs')->orderByDesc('failed_at')->limit(20)->get();
        $pendingJobsCount = DB::table('jobs')->count();
        $sheetsEnabled = (bool) config('sheets.enabled', false);

        return view('sync-status.index', compact('logs', 'failedJobs', 'pendingJobsCount', 'sheetsEnabled'));
    }

    public function syncNow(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        SyncSheetsSummaryJob::dispatch()->onQueue((string) config('sheets.queue', 'sheets'));

        return back()->with('success', __('app.sync_dispatched'));
    }

    public function rebuild(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        RebuildSheetsJob::dispatch()->onQueue((string) config('sheets.queue', 'sheets'));

        return back()->with('success', __('app.rebuild_dispatched'));
    }

    public function retryFailed(Request $request, string $uuid): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', __('app.retry_dispatched'));
    }
}
