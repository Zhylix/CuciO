@extends('layouts.app')

@section('title', __('app.expenses'))

@section('content')
<div class="space-y-4">
    <!-- Filter & Total -->
    <x-card>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form method="GET" class="flex flex-wrap gap-3 items-end">
                <x-input name="date_from" type="date" :label="__('app.date') . ' (From)'" :value="request('date_from')" />
                <x-input name="date_to" type="date" :label="__('app.date') . ' (To)'" :value="request('date_to')" />
                <x-select name="expense_category_id" :label="__('nav.expense_categories')">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('expense_category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </x-select>
                <div class="flex items-center gap-2">
                    <x-button type="submit" variant="dark">{{ __('app.filter') }}</x-button>
                    <x-button :href="route('expenses.index')" variant="secondary">{{ __('app.reset') }}</x-button>
                </div>
            </form>

            <div class="text-right">
                <div class="text-xs font-medium text-slate-500">{{ __('pos.total') }}</div>
                <div class="text-xl font-bold text-rose-600 tabular-nums">{{ \App\Support\Currency::idr($filteredTotal) }}</div>
            </div>
        </div>

        @if($categorySubtotals->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-slate-100">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2.5">
                    {{ __('pos.subtotal') }} {{ __('nav.expense_categories') }}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach($categorySubtotals as $item)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2">
                            <div class="min-w-0">
                                <div class="text-xs font-medium text-slate-700 truncate">{{ $item['name'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item['count'] }} item</div>
                            </div>
                            <div class="text-sm font-semibold text-rose-600 tabular-nums whitespace-nowrap">
                                {{ \App\Support\Currency::idr($item['subtotal']) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card :title="__('app.create')">
            @if($categories->isEmpty())
                <x-alert variant="warning">
                    <p>{{ __('app.no_expense_categories') }}</p>
                    @can('viewAny', \App\Models\ExpenseCategory::class)
                        <div class="mt-3">
                            <x-button :href="route('expense-categories.index')" variant="warning" size="xs">
                                + {{ __('app.add_expense_category') }}
                            </x-button>
                        </div>
                    @endcan
                </x-alert>
            @else
                <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-input name="expense_date" type="date" :label="__('app.date')" :value="old('expense_date', now()->toDateString())" required />
                    <x-select name="expense_category_id" :label="__('nav.expense_categories')" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('expense_category_id') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="description" :label="__('app.description')" :value="old('description')" required />
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('app.amount') }} (Rp) <span class="text-rose-500">*</span></label>
                        <x-rupiah-input name="amount" :value="old('amount')" required />
                    </div>
                    <x-select name="payment_method" :label="__('pos.payment_method')">
                        @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ __('pos.payment_methods.' . $method) }}</option>
                        @endforeach
                    </x-select>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_commission_payout" value="1" @checked(old('is_commission_payout')) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Pembayaran Komisi Washer (dikecualikan dari beban P&amp;L agar tidak double-counting)</span>
                    </label>
                    <x-input name="paid_by" label="Paid By" :value="old('paid_by', auth()->user()->name)" />
                    <div>
                        <label for="expense_receipt" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.receipt') }} (JPG/PNG/PDF, max 2MB)</label>
                        <input id="expense_receipt" type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf"
                               class="w-full min-h-[44px] lg:min-h-0 text-xs text-slate-600 file:mr-3 file:py-2.5 lg:file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                    </div>
                    <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
                </form>
            @endif
        </x-card>

        <div class="lg:col-span-2">
            <x-table>
                <thead>
                    <tr>
                        <th>{{ __('app.date') }}</th>
                        <th>{{ __('app.description') }}</th>
                        <th>Paid By</th>
                        <th class="text-right">{{ __('app.amount') }}</th>
                        <th class="text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td class="text-slate-500 tabular-nums whitespace-nowrap">{{ $expense->expense_date?->format('Y-m-d') }}</td>
                            <td>
                                <div class="font-medium text-slate-900">{{ $expense->description }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $expense->expenseCategory?->name ?? __('inventory.expense_categories.' . $expense->category) }}
                                </div>
                            </td>
                            <td class="text-xs text-slate-600">{{ $expense->paid_by ?? $expense->user?->name ?? '-' }}</td>
                            <td class="text-right font-semibold text-rose-600 tabular-nums whitespace-nowrap">{{ \App\Support\Currency::idr($expense->amount) }}</td>
                            <td class="text-right space-x-2 whitespace-nowrap">
                                @if($expense->receipt_path)
                                    <a href="{{ route('expenses.receipt', $expense) }}" target="_blank" class="text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline">{{ __('pos.receipt') }}</a>
                                @endif
                                <a href="{{ route('expenses.edit', $expense) }}" class="text-xs font-medium text-brand-600 hover:text-brand-700 hover:underline">{{ __('app.edit') }}</a>
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST" class="inline" data-confirm="{{ __('app.confirm_delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="banknotes" :title="__('app.no_data')" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($expenses->hasPages())
                    <x-slot:pagination>{{ $expenses->links() }}</x-slot:pagination>
                @endif
            </x-table>
        </div>
    </div>
</div>
@endsection
