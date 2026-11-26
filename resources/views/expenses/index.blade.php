@extends('layouts.app')

@section('title', __('app.expenses'))

@section('content')
<div class="space-y-4">
    <!-- Filter & Total -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs text-slate-500 mb-1">{{ __('app.date') }} (From)</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">{{ __('app.date') }} (To)</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">{{ __('nav.expense_categories') }}</label>
                <select name="expense_category_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('expense_category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium">{{ __('app.filter') }}</button>
            <a href="{{ route('expenses.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm">{{ __('app.reset') }}</a>
        </form>

        <div class="text-right">
            <div class="text-xs text-slate-500">{{ __('pos.total') }}</div>
            <div class="text-lg font-bold text-rose-600">{{ \App\Support\Currency::idr($filteredTotal) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.create') }}</h2>
            <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('app.date') }} *</label>
                    <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('nav.expense_categories') }} *</label>
                    <select name="expense_category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('app.description') }} *</label>
                    <input type="text" name="description" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('app.amount') }} (Rp) *</label>
                    <x-rupiah-input name="amount" :value="old('amount')" required />
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('pos.payment_method') }}</label>
                    <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                            <option value="{{ $method }}">{{ __('pos.payment_methods.' . $method) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Paid By</label>
                    <input type="text" name="paid_by" value="{{ auth()->user()->name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">{{ __('pos.receipt') }} (JPG/PNG/PDF, max 2MB)</label>
                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-slate-600">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">{{ __('app.date') }}</th>
                        <th class="px-4 py-3">{{ __('app.description') }}</th>
                        <th class="px-4 py-3">Paid By</th>
                        <th class="px-4 py-3 text-right">{{ __('app.amount') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $expense)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $expense->expense_date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $expense->description }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $expense->expenseCategory?->name ?? __('inventory.expense_categories.' . $expense->category) }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $expense->paid_by ?? $expense->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ \App\Support\Currency::idr($expense->amount) }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                @if($expense->receipt_path)
                                    <a href="{{ route('expenses.receipt', $expense) }}" target="_blank" class="text-xs text-emerald-600 hover:underline">{{ __('pos.receipt') }}</a>
                                @endif
                                <a href="{{ route('expenses.edit', $expense) }}" class="text-xs text-sky-600 hover:underline">{{ __('app.edit') }}</a>
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-100">{{ $expenses->links() }}</div>
        </div>
    </div>
</div>
@endsection
