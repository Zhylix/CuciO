@extends('layouts.app')

@section('title', __('app.activity_logs'))

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('app.users') }}</label>
            <select name="causer_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('app.all') }}</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('causer_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Event</label>
            <select name="event" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['created', 'updated', 'deleted'] as $ev)
                    <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ ucfirst($ev) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('app.date') }}</label>
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium">{{ __('app.filter') }}</button>
        <a href="{{ route('activity-logs.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm">{{ __('app.reset') }}</a>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">{{ __('app.created_at') }} (WIB)</th>
                        <th class="px-4 py-3">{{ __('app.users') }}</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">Changes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($activities as $activity)
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $activity->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $activity->causer?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $activity->event ?? $activity->description }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ class_basename($activity->subject_type ?? '') }} #{{ $activity->subject_id }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-md truncate">
                                {{ json_encode($activity->properties?->get('attributes', [])) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $activities->links() }}</div>
    </div>
</div>
@endsection
