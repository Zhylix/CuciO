@extends('layouts.app')

@section('title', __('app.edit') . ' ' . __('app.expenses'))

@section('content')
<div class="max-w-lg">
    <x-card :title="__('app.edit') . ' ' . __('app.expenses')">
        <form action="{{ route('expenses.update', $expense) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <x-input name="expense_date" type="date" :label="__('app.date')" :value="old('expense_date', $expense->expense_date?->format('Y-m-d'))" required />

            <x-select name="expense_category_id" :label="__('nav.expense_categories')" required>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </x-select>

            <x-input name="description" :label="__('app.description')" :value="old('description', $expense->description)" required />

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('app.amount') }} (Rp) <span class="text-rose-500">*</span></label>
                <x-rupiah-input name="amount" :value="old('amount', $expense->amount)" required />
            </div>

            <x-select name="payment_method" :label="__('pos.payment_method')">
                @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                    <option value="{{ $method }}" @selected(old('payment_method', $expense->payment_method) === $method)>{{ __('pos.payment_methods.' . $method) }}</option>
                @endforeach
            </x-select>

            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_commission_payout" value="1" @checked(old('is_commission_payout', $expense->is_commission_payout)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>Pembayaran Komisi Washer (dikecualikan dari beban P&amp;L agar tidak double-counting)</span>
            </label>

            <x-input name="paid_by" label="Paid By" :value="old('paid_by', $expense->paid_by)" />

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.receipt') }} (JPG/PNG/PDF, max 2MB)</label>
                <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                @if($expense->receipt_path)
                    <a href="{{ route('expenses.receipt', $expense) }}" target="_blank" class="inline-block mt-1.5 text-xs font-medium text-emerald-600 hover:text-emerald-700 hover:underline">{{ __('pos.view') }} {{ __('pos.receipt') }}</a>
                @endif
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
                <x-button :href="route('expenses.index')" variant="secondary">{{ __('app.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
