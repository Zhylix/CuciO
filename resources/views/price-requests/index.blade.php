@extends('layouts.app')

@section('title', __('app.price_requests'))

@section('content')
<x-table>
    <thead>
        <tr>
            <th>{{ __('app.services') }}</th>
            <th>{{ __('app.requested_by') }}</th>
            <th class="text-right">{{ __('app.current_price') }}</th>
            <th class="text-right">{{ __('app.proposed_price') }}</th>
            <th>{{ __('app.reason') }}</th>
            <th>{{ __('app.status') }}</th>
            <th class="text-right">{{ __('app.actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($requests as $req)
            @php
                $statusVariant = match($req->status) {
                    'approved' => 'success',
                    'rejected' => 'danger',
                    default => 'warning',
                };
            @endphp
            <tr>
                <td class="font-medium text-slate-900">
                    <div class="flex items-center gap-2.5">
                        <x-image-thumb :src="$req->service?->image_url" :alt="$req->service?->name" size="h-8 w-8" />
                        <span>{{ $req->service?->name }}</span>
                    </div>
                </td>
                <td>{{ $req->requester?->name }}</td>
                <td class="text-right text-slate-500 tabular-nums">{{ \App\Support\Currency::idr($req->current_price) }}</td>
                <td class="text-right font-semibold text-brand-700 tabular-nums">{{ \App\Support\Currency::idr($req->proposed_price) }}</td>
                <td class="text-xs text-slate-600">{{ $req->reason ?? '-' }}</td>
                <td>
                    <x-badge :variant="$statusVariant" size="sm" dot>
                        {{ __('app.price_statuses.' . $req->status) }}
                    </x-badge>
                </td>
                <td class="text-right space-x-1.5 whitespace-nowrap">
                    @if($req->status === 'pending' && auth()->user()->isOwner())
                        <form action="{{ route('price-requests.approve', $req) }}" method="POST" class="inline">
                            @csrf
                            <x-button type="submit" variant="success" size="xs">{{ __('app.approve') }}</x-button>
                        </form>
                        <form action="{{ route('price-requests.reject', $req) }}" method="POST" class="inline">
                            @csrf
                            <x-button type="submit" variant="danger" size="xs">{{ __('app.reject') }}</x-button>
                        </form>
                    @else
                        <span class="text-xs text-slate-400">{{ $req->reviewer?->name ?? '-' }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-empty-state icon="check-badge" :title="__('app.no_data')" />
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($requests->hasPages())
        <x-slot:pagination>{{ $requests->links() }}</x-slot:pagination>
    @endif
</x-table>
@endsection
