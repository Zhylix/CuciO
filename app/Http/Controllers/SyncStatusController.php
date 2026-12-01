<?php

namespace App\Http\Controllers;

use App\Jobs\Sheets\RebuildSheetsJob;
use App\Jobs\Sheets\SyncSheetsSummaryJob;
use App\Models\SheetSyncLog;
use App\Services\Sheets\SheetsSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class SyncStatusController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        $logs = SheetSyncLog::latest()->paginate(25);
        $latestLog = SheetSyncLog::latest()->first();
        $failedJobs = DB::table('failed_jobs')->orderByDesc('failed_at')->limit(20)->get();
        $pendingJobsCount = DB::table('jobs')->count();
        $sheetsEnabled = (bool) config('sheets.enabled', false);
        [$isConfigured, $missingEnvVars] = $this->checkConfiguration();

        return view('sync-status.index', compact(
            'logs',
            'latestLog',
            'failedJobs',
            'pendingJobsCount',
            'sheetsEnabled',
            'isConfigured',
            'missingEnvVars'
        ));
    }

    public function syncNow(Request $request, SheetsSyncService $syncService): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$isConfigured] = $this->checkConfiguration();
        if (! $isConfigured) {
            SheetSyncLog::create([
                'job_name' => SyncSheetsSummaryJob::class,
                'tab_name' => 'Summary',
                'action' => 'sync',
                'status' => 'failed',
                'rows_affected' => 0,
                'retry_count' => 0,
                'error_message' => __('app.sheets_not_configured_short'),
                'started_at' => now(),
                'finished_at' => now(),
            ]);

            return back()
                ->with('error', __('app.sheets_not_configured_banner'))
                ->withErrors(['sheets' => __('app.sheets_not_configured_banner')]);
        }

        try {
            $syncService->rebuildAll(SyncSheetsSummaryJob::class);

            return back()->with('success', __('app.rebuild_completed'));
        } catch (Throwable $e) {
            return back()
                ->with('error', __('app.sync_failed_toast', ['tab' => 'Summary', 'error' => $e->getMessage()]))
                ->withErrors(['sheets' => $e->getMessage()]);
        }
    }

    public function rebuild(Request $request, SheetsSyncService $syncService): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$isConfigured] = $this->checkConfiguration();
        if (! $isConfigured) {
            SheetSyncLog::create([
                'job_name' => RebuildSheetsJob::class,
                'tab_name' => 'All',
                'action' => 'rebuild',
                'status' => 'failed',
                'rows_affected' => 0,
                'retry_count' => 0,
                'error_message' => __('app.sheets_not_configured_short'),
                'started_at' => now(),
                'finished_at' => now(),
            ]);

            return back()
                ->with('error', __('app.sheets_not_configured_banner'))
                ->withErrors(['sheets' => __('app.sheets_not_configured_banner')]);
        }

        try {
            $syncService->rebuildAll(RebuildSheetsJob::class);

            return back()->with('success', __('app.rebuild_completed'));
        } catch (Throwable $e) {
            return back()
                ->with('error', __('app.sync_failed_toast', ['tab' => 'All', 'error' => $e->getMessage()]))
                ->withErrors(['sheets' => $e->getMessage()]);
        }
    }

    public function retryFailed(Request $request, string $uuid): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', __('app.retry_dispatched'));
    }

    public function latest(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        $latestLog = SheetSyncLog::latest()->first();

        return response()->json([
            'pending_jobs_count' => DB::table('jobs')->count(),
            'latest_log' => $latestLog ? [
                'id' => $latestLog->id,
                'tab_name' => $latestLog->tab_name ?? '-',
                'status' => $latestLog->status,
                'rows_affected' => (int) $latestLog->rows_affected,
                'error_message' => $latestLog->error_message,
            ] : null,
        ]);
    }

    /**
     * @return array{0: bool, 1: array<int, string>}
     */
    private function checkConfiguration(): array
    {
        $missing = [];

        if (! config('sheets.enabled', false)) {
            $missing[] = 'SHEETS_SYNC_ENABLED=true';
        }

        if (trim((string) config('sheets.spreadsheet_id', '')) === '') {
            $missing[] = 'GOOGLE_SHEETS_SPREADSHEET_ID';
        }

        $credentialsPath = (string) config('sheets.service_account_json_path', '');
        if ($credentialsPath === '' || ! is_file($credentialsPath)) {
            $missing[] = 'GOOGLE_SERVICE_ACCOUNT_JSON_PATH';
        }

        return [$missing === [], $missing];
    }
}
