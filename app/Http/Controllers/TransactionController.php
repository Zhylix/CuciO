<?php

namespace App\Http\Controllers;

use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    public function pos(): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('name')->get();
        $services = Service::where('is_active', true)->with(['vehicleType', 'servicePrices'])->orderBy('is_addon')->orderBy('name')->get();
        $washers = Washer::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->limit(100)->get();

        $priceMap = [];
        foreach ($services as $service) {
            $priceMap[$service->id] = [
                'default' => (int) $service->price,
                'by_vehicle' => $service->servicePrices
                    ->where('is_active', true)
                    ->pluck('price', 'vehicle_type_id')
                    ->map(fn ($p) => (int) $p)
                    ->all(),
            ];
        }

        $activeQueue = Transaction::with(['items', 'vehicleType', 'washer'])
            ->whereIn('wash_status', ['waiting', 'washing', 'ready'])
            ->orderBy('transaction_at')
            ->get();

        return view('pos.index', compact('vehicleTypes', 'services', 'washers', 'customers', 'priceMap', 'activeQueue'));
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = Transaction::with(['vehicleType', 'washer', 'cashier', 'customer'])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%' . $request->string('search') . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhere('plate_number', 'like', $term)
                        ->orWhere('customer_name', 'like', $term);
                });
            })
            ->when($request->filled('wash_status'), fn ($q) => $q->where('wash_status', $request->string('wash_status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('transaction_at', '>=', $request->string('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('transaction_at', '<=', $request->string('date_to')))
            ->latest('transaction_at')
            ->paginate(20)
            ->withQueryString();

        return view('transactions.index', compact('transactions'));
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $transaction = $this->transactionService->create($request->validated(), $request->user());

        return redirect()
            ->route('pos.index')
            ->with('success', __('pos.transaction_created') . " ({$transaction->invoice_number})");
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);

        return view('transactions.show', compact('transaction'));
    }

    public function receipt(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);

        return view('transactions.receipt', compact('transaction'));
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'wash_status' => ['required', 'string', 'in:waiting,washing,ready,completed'],
        ]);

        $this->transactionService->updateWashStatus($transaction, $validated['wash_status']);

        return back()->with('success', __('pos.status_updated'));
    }

    public function markPaid(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:cash,qris,transfer,debit'],
        ]);

        $this->transactionService->markPaid($transaction, $validated['payment_method'] ?? null);

        return back()->with('success', __('pos.payment_updated'));
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $this->transactionService->delete($transaction);

        return redirect()
            ->route('transactions.index')
            ->with('success', __('app.deleted_successfully'));
    }
}
