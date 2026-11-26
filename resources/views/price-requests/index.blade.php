@extends('layouts.app')

@section('title', __('app.price_requests'))

@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">{{ __('app.services') }}</th>
                <th class="px-4 py-3">{{ __('app.requested_by') }}</th>
                <th class="px-4 py-3 text-right">{{ __('app.current_price') }}</th>
                <th class="px-4 py-3 text-right">{{ __('app.proposed_price') }}</th>
                <th class="px-4 py-3">{{ __('app.reason') }}</th>
                <th class="px-4 py-3">{{ __('app.status') }}</th>
                <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($requests as $req)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $req->service?->name }}</td>
                    <td class="px-4 py-3">{{ $req->requester?->name }}</td>
                    <td class="px-4 py-3 text-right text-slate-500">{{ \App\Support\Currency::idr($req->current_price) }}</td>
                    <td class="px-4 py-3 text-right font-semibold text-sky-700">{{ \App\Support\Currency::idr($req->proposed_price) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $req->reason ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                            {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ __('app.price_statuses.' . $req->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2">
                        @if($req->status === 'pending' && auth()->user()->isOwner())
                            <form action="{{ route('price-requests.approve', $req) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs">{{ __('app.approve') }}</button>
                            </form>
                            <form action="{{ route('price-requests.reject', $req) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white text-xs">{{ __('app.reject') }}</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">{{ $req->reviewer?->name ?? '-' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4 border-t border-slate-100">{{ $requests->links() }}</div>
</div>
@endsection
