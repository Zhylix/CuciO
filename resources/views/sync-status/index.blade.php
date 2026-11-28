@extends('layouts.app')

@section('title', __('app.sync_status'))

@section('content')
<div class="space-y-6"
     x-data="{
         lastLogId: {{ (int) ($latestLog?->id ?? 0) }},
         pendingJobs: {{ (int) $pendingJobsCount }},
         polling: null,
         successTemplate: @js(__('app.sync_success_toast')),
         failedTemplate: @js(__('app.sync_failed_toast')),
         genericError: @js(__('app.sync_failed_generic')),
         init() {
             if (this.pendingJobs > 0 || @js((bool) session('success'))) {
                 this.startPolling();
             }
         },
         startPolling() {
             if (this.polling) return;
             this.polling = setInterval(() => this.checkLatest(), 3000);
         },
         async checkLatest() {
             try {
                 const res = await fetch('{{ route('sync-status.latest') }}', {
                     headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                 });
                 if (!res.ok) return;
                 const data = await res.json();
                 this.pendingJobs = data.pending_jobs_count ?? 0;

                 if (data.latest_log && data.latest_log.id > this.lastLogId) {
                     this.lastLogId = data.latest_log.id;
                     const log = data.latest_log;
                     if (log.status === 'success') {
                         const msg = this.successTemplate
                             .replace(':tab', log.tab_name || '-')
                             .replace(':rows', log.rows_affected ?? 0);
                         this.$dispatch('toast', { variant: 'success', message: msg });
                     } else if (log.status === 'failed') {
                         const msg = this.failedTemplate
                             .replace(':tab', log.tab_name || '-')
                             .replace(':error', log.error_message || this.genericError);
                         this.$dispatch('toast', { variant: 'danger', message: msg });
                     }
                 }

                 if (this.pendingJobs === 0 && this.polling) {
                     clearInterval(this.polling);
                     this.polling = null;
                 }
             } catch (e) {}
         }
     }">
    @if(! $isConfigured)
        <x-alert variant="warning" :title="__('app.sheets_not_configured_title')">
            <p>{{ __('app.sheets_not_configured_banner') }}</p>
            <p class="pt-1">
                <span class="font-semibold">{{ __('app.sheets_required_env') }}:</span>
                <span class="font-mono">{{ implode(', ', $missingEnvVars) }}</span>
            </p>
        </x-alert>
    @endif

    @if($latestLog)
        <x-card>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                <span class="font-semibold text-slate-800">{{ __('app.sheets_last_status') }}:</span>
                <x-badge :variant="$latestLog->status === 'success' ? 'success' : 'danger'" size="sm" dot>
                    {{ strtoupper($latestLog->status) }}
                </x-badge>
                <span class="tabular-nums">@wib($latestLog->created_at, 'Y-m-d H:i:s') WIB</span>
                @if($latestLog->error_message)
                    <span class="text-rose-600">— {{ \Illuminate\Support\Str::limit($latestLog->error_message, 120) }}</span>
                @endif
            </div>
        </x-card>
    @endif

    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-2.5">
                <x-badge :variant="$sheetsEnabled ? 'success' : 'warning'" dot>
                    {{ $sheetsEnabled ? __('app.sync_enabled') : __('app.sync_disabled') }}
                </x-badge>
                <span class="text-xs text-slate-500 tabular-nums">{{ __('app.queue_status') }}: <span x-text="pendingJobs">{{ $pendingJobsCount }}</span></span>
            </div>

            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
                <form action="{{ route('sync-status.sync-now') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    <x-button type="submit" size="sm" class="w-full sm:w-auto">{{ __('app.sync_now') }}</x-button>
                </form>
                <form action="{{ route('sync-status.rebuild') }}" method="POST" class="w-full sm:w-auto">
                    @csrf
                    <x-button type="submit" variant="dark" size="sm" class="w-full sm:w-auto">{{ __('app.rebuild_sheets') }}</x-button>
                </form>
            </div>
        </div>
    </x-card>

    @if($failedJobs->isNotEmpty())
        <x-table class="border-rose-200">
            <x-slot:header>
                <div class="font-semibold text-sm text-rose-800">
                    {{ __('app.failed_jobs') }} ({{ $failedJobs->count() }})
                </div>
            </x-slot:header>
            <thead>
                <tr>
                    <th>UUID</th>
                    <th>Queue</th>
                    <th>{{ __('app.error_message') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($failedJobs as $job)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $job->uuid }}</td>
                        <td>{{ $job->queue }}</td>
                        <td class="text-xs text-rose-700 max-w-md truncate">{{ \Illuminate\Support\Str::before((string) $job->exception, "\n") }}</td>
                        <td class="text-right">
                            <form action="{{ route('sync-status.retry', $job->uuid) }}" method="POST">
                                @csrf
                                <x-button type="submit" size="xs">{{ __('app.retry') }}</x-button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    <x-table>
        <x-slot:header>
            <div class="font-semibold text-sm text-slate-900">{{ __('app.sync_logs') }}</div>
        </x-slot:header>
        <thead>
            <tr>
                <th>{{ __('app.created_at') }}</th>
                <th>{{ __('app.tab_name') }}</th>
                <th>{{ __('app.status') }}</th>
                <th class="text-right">{{ __('app.rows_affected') }}</th>
                <th class="text-right">Retries</th>
                <th>{{ __('app.error_message') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-xs text-slate-500 tabular-nums">@wib($log->created_at, 'Y-m-d H:i:s')</td>
                    <td class="font-medium text-slate-900">{{ $log->tab_name ?? '-' }}</td>
                    <td>
                        <x-badge :variant="$log->status === 'success' ? 'success' : ($log->status === 'failed' ? 'danger' : 'neutral')" size="sm" dot>
                            {{ $log->status }}
                        </x-badge>
                    </td>
                    <td class="text-right tabular-nums">{{ $log->rows_affected }}</td>
                    <td class="text-right tabular-nums">{{ $log->retry_count }}</td>
                    <td class="text-xs text-rose-600">{{ $log->error_message ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state icon="arrow-path" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($logs->hasPages())
            <x-slot:pagination>{{ $logs->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
