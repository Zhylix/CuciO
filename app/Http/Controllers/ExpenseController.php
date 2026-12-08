<?php

namespace App\Http\Controllers;

use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenseService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Expense::class);

        $query = Expense::with(['user', 'expenseCategory'])
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->string('date_to')))
            ->when($request->filled('expense_category_id'), fn ($q) => $q->where('expense_category_id', $request->integer('expense_category_id')));

        $filteredTotal = (int) (clone $query)->sum('amount');

        $subtotalRows = (clone $query)
            ->reorder()
            ->selectRaw('expense_category_id, category, COUNT(*) as items_count, SUM(amount) as subtotal')
            ->groupBy('expense_category_id', 'category')
            ->orderByDesc('subtotal')
            ->get();

        $subtotalCategories = ExpenseCategory::withTrashed()
            ->whereIn('id', $subtotalRows->pluck('expense_category_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $categorySubtotals = $subtotalRows->map(function (Expense $row) use ($subtotalCategories): array {
            $cat = $row->expense_category_id ? $subtotalCategories->get($row->expense_category_id) : null;

            return [
                'expense_category_id' => $row->expense_category_id,
                'name' => $cat?->name ?? __('inventory.expense_categories.'.$row->category),
                'count' => (int) $row->items_count,
                'subtotal' => (int) $row->subtotal,
            ];
        });

        $expenses = $query
            ->latest('expense_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();

        return view('expenses.index', compact('expenses', 'categories', 'filteredTotal', 'categorySubtotals'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Expense::class);

        $this->expenseService->create(
            $request->validated(),
            $request->user(),
            $request->file('receipt')
        );

        return redirect()->route('expenses.index')->with('success', __('app.saved_successfully'));
    }

    public function edit(Expense $expense): View
    {
        Gate::authorize('update', $expense);

        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();

        return view('expenses.edit', compact('expense', 'categories'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        Gate::authorize('update', $expense);

        $this->expenseService->update(
            $expense,
            $request->validated(),
            $request->file('receipt')
        );

        return redirect()->route('expenses.index')->with('success', __('app.updated_successfully'));
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);

        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ];

        $extension = strtolower(pathinfo($expense->receipt_path, PATHINFO_EXTENSION));
        if ($extension === 'pdf') {
            return Storage::disk('local')->download(
                $expense->receipt_path,
                'expense-receipt-' . $expense->id . '.pdf',
                $headers
            );
        }

        return Storage::disk('local')->response($expense->receipt_path, null, $headers);
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        Gate::authorize('delete', $expense);

        $this->expenseService->delete($expense);

        return redirect()->route('expenses.index')->with('success', __('app.deleted_successfully'));
    }
}
