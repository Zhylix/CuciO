@extends('layouts.app')

@section('title', __('app.activity_logs'))

@section('content')
<div class="space-y-4">
    <x-card>
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <x-select name="causer_id" :label="__('app.users')">
                <option value="">{{ __('app.all') }}</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('causer_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </x-select>

            <x-select name="event" label="Event">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['created', 'updated', 'deleted'] as $ev)
                    <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ ucfirst($ev) }}</option>
                @endforeach
            </x-select>

            <x-input type="date" name="date" :label="__('app.date')" :value="request('date')" />

            <div class="flex items-center gap-2">
                <x-button type="submit" variant="dark">{{ __('app.filter') }}</x-button>
                <x-button :href="route('activity-logs.index')" variant="secondary">{{ __('app.reset') }}</x-button>
            </div>
        </form>
    </x-card>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('app.created_at') }} (WIB)</th>
                <th>{{ __('app.users') }}</th>
                <th>Event</th>
                <th>Subject</th>
                <th>Changes</th>
            </tr>
        </thead>
        <tbody>
            @forelse($activities as $activity)
                @php
                    $eventVariant = match($activity->event) {
                        'created' => 'success',
                        'updated' => 'info',
                        'deleted' => 'danger',
                        default => 'neutral',
                    };
                @endphp
                <tr>
                    <td class="text-xs text-slate-500 tabular-nums whitespace-nowrap">@wib($activity->created_at, 'Y-m-d H:i:s')</td>
                    <td class="font-medium text-slate-900">{{ $activity->causer?->name ?? 'System' }}</td>
                    <td>
                        <x-badge :variant="$eventVariant" size="sm">
                            {{ $activity->event ?? $activity->description }}
                        </x-badge>
                    </td>
                    <td class="font-mono text-xs text-slate-600">{{ class_basename($activity->subject_type ?? '') }} #{{ $activity->subject_id }}</td>
                    <td class="text-xs text-slate-600 max-w-md truncate font-mono">
                        {{ json_encode($activity->properties?->get('attributes', [])) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-empty-state icon="clipboard-document-list" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($activities->hasPages())
            <x-slot:pagination>{{ $activities->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
