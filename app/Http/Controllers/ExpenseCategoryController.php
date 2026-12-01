<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseCategory\StoreExpenseCategoryRequest;
use App\Http\Requests\ExpenseCategory\UpdateExpenseCategoryRequest;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ExpenseCategory::class);

        $categories = ExpenseCategory::orderBy('name')->paginate(20);

        return view('expense-categories.index', compact('categories'));
    }

    public function store(StoreExpenseCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', ExpenseCategory::class);

        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        DB::transaction(function () use ($data): void {
            ExpenseCategory::releaseTrashedCode($data['code']);
            ExpenseCategory::create($data);
        });

        return back()->with('success', __('app.saved_successfully'));
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('update', $expenseCategory);

        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        DB::transaction(function () use ($expenseCategory, $data): void {
            ExpenseCategory::releaseTrashedCode($data['code']);
            $expenseCategory->update($data);
        });

        return back()->with('success', __('app.updated_successfully'));
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        Gate::authorize('delete', $expenseCategory);

        $expenseCategory->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
