@extends('layouts.app')

@section('title', __('app.sync_status'))

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $sheetsEnabled ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $sheetsEnabled ? __('app.sync_enabled') : __('app.sync_disabled') }}
                </span>
                <span class="text-xs text-slate-500">{{ __('app.queue_status') }}: {{ $pendingJobsCount }}</span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <form action="{{ route('sync-status.sync-now') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium">
                    {{ __('app.sync_now') }}
                </button>
            </form>
            <form action="{{ route('sync-status.rebuild') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium">
                    {{ __('app.rebuild_sheets') }}
                </button>
            </form>
        </div>
    </div>

    @if($failedJobs->isNotEmpty())
        <div class="bg-white rounded-xl border border-rose-200 overflow-hidden">
            <div class="px-5 py-3 bg-rose-50 border-b border-rose-200 font-semibold text-sm text-rose-800">
                {{ __('app.failed_jobs') }} ({{ $failedJobs->count() }})
            </div>
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2">UUID</th>
                        <th class="px-4 py-2">Queue</th>
                        <th class="px-4 py-2">{{ __('app.error_message') }}</th>
                        <th class="px-4 py-2 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($failedJobs as $job)
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs">{{ $job->uuid }}</td>
                            <td class="px-4 py-2">{{ $job->queue }}</td>
                            <td class="px-4 py-2 text-xs text-rose-700 max-w-md truncate">{{ $job->exception }}</td>
                            <td class="px-4 py-2 text-right">
                                <form action="{{ route('sync-status.retry', $job->uuid) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded bg-sky-600 text-white text-xs">{{ __('app.retry') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 font-semibold text-sm text-slate-800">{{ __('app.sync_logs') }}</div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.created_at') }}</th>
                    <th class="px-4 py-3">{{ __('app.tab_name') }}</th>
                    <th class="px-4 py-3">{{ __('app.status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.rows_affected') }}</th>
                    <th class="px-4 py-3 text-right">Retries</th>
                    <th class="px-4 py-3">{{ __('app.error_message') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $log->tab_name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700') }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $log->rows_affected }}</td>
                        <td class="px-4 py-3 text-right">{{ $log->retry_count }}</td>
                        <td class="px-4 py-3 text-xs text-rose-600">{{ $log->error_message ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
