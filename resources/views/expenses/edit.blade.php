@extends('layouts.app')

@section('title', __('app.edit') . ' ' . __('app.expenses'))

@section('content')
<div class="max-w-lg bg-white rounded-xl border border-slate-200 p-6">
    <form action="{{ route('expenses.update', $expense) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('app.date') }} *</label>
            <input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('nav.expense_categories') }} *</label>
            <select name="expense_category_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('app.description') }} *</label>
            <input type="text" name="description" value="{{ old('description', $expense->description) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('app.amount') }} (Rp) *</label>
            <x-rupiah-input name="amount" :value="old('amount', $expense->amount)" required />
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('pos.payment_method') }}</label>
            <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                    <option value="{{ $method }}" @selected(old('payment_method', $expense->payment_method) === $method)>{{ __('pos.payment_methods.' . $method) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">Paid By</label>
            <input type="text" name="paid_by" value="{{ old('paid_by', $expense->paid_by) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-600 mb-1">{{ __('pos.receipt') }} (JPG/PNG/PDF, max 2MB)</label>
            <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full text-xs text-slate-600">
            @if($expense->receipt_path)
                <a href="{{ route('expenses.receipt', $expense) }}" target="_blank" class="inline-block mt-1 text-xs text-emerald-600 hover:underline">{{ __('pos.view') }} {{ __('pos.receipt') }}</a>
            @endif
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
            <a href="{{ route('expenses.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
