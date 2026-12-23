<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentRequiredException;
use App\Http\Requests\Transaction\StoreTransactionAddonRequest;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {}

    public function pos(): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $vehicleTypes = VehicleType::with('basePriceService')->where('is_active', true)->orderBy('name')->get();
        $services = Service::where('is_active', true)->with(['vehicleType', 'servicePrices'])->orderBy('is_addon')->orderBy('name')->get();
        $washers = Washer::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->limit(100)->get();
        $customersJson = $customers->map(fn (Customer $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'plate_number' => $c->plate_number,
            'vehicle_type_id' => $c->vehicle_type_id,
        ])->values();

        $vehiclePriceMap = $vehicleTypes
            ->pluck('price', 'id')
            ->map(fn ($p) => (int) $p)
            ->all();

        $priceMap = [];
        foreach ($services as $service) {
            $priceMap[$service->id] = [
                'default' => (int) $service->price,
                'is_addon' => (bool) $service->is_addon,
                'by_vehicle' => $service->servicePrices
                    ->where('is_active', true)
                    ->pluck('price', 'vehicle_type_id')
                    ->map(fn ($p) => (int) $p)
                    ->all(),
            ];
        }

        $addonPresets = $services
            ->where('is_addon', true)
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => (int) $service->price,
                'by_vehicle' => $service->servicePrices
                    ->where('is_active', true)
                    ->pluck('price', 'vehicle_type_id')
                    ->map(fn ($p) => (int) $p)
                    ->all(),
            ])
            ->values()
            ->all();

        $activeQueue = Transaction::with(['items', 'vehicleType', 'washer'])
            ->where(function ($q): void {
                $q->whereIn('wash_status', ['waiting', 'washing', 'ready'])
                    ->orWhere(function ($sub): void {
                        $sub->where('wash_status', 'completed')
                            ->where('payment_status', 'unpaid');
                    });
            })
            ->orderBy('transaction_at')
            ->orderBy('id')
            ->get();

        $idempotencyKey = Str::uuid()->toString();

        return view('pos.index', compact('vehicleTypes', 'vehiclePriceMap', 'services', 'addonPresets', 'washers', 'customers', 'customersJson', 'priceMap', 'activeQueue', 'idempotencyKey'));
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Transaction::class);

        $transactions = Transaction::with(['vehicleType', 'washer', 'cashier', 'customer'])
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhere('plate_number', 'like', $term)
                        ->orWhere('customer_name', 'like', $term);
                });
            })
            ->when($request->filled('wash_status'), fn ($q) => $q->where('wash_status', $request->string('wash_status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('date_from'), function ($q) use ($request): void {
                try {
                    $q->where('transaction_at', '>=', Carbon::parse((string) $request->string('date_from'))->startOfDay());
                } catch (\Throwable) {
                    // Ignore malformed date filter
                }
            })
            ->when($request->filled('date_to'), function ($q) use ($request): void {
                try {
                    $q->where('transaction_at', '<=', Carbon::parse((string) $request->string('date_to'))->endOfDay());
                } catch (\Throwable) {
                    // Ignore malformed date filter
                }
            })
            ->latest('transaction_at')
            ->paginate(20)
            ->withQueryString();

        $unpaidCompletedStats = Transaction::query()
            ->where('wash_status', 'completed')
            ->where('payment_status', 'unpaid')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->first();

        return view('transactions.index', [
            'transactions' => $transactions,
            'unpaidCompletedCount' => (int) ($unpaidCompletedStats->total_count ?? 0),
            'unpaidCompletedTotal' => (int) ($unpaidCompletedStats->total_amount ?? 0),
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        $idemKey = $request->input('_idempotency_key');
        $cleanIdemKey = (is_string($idemKey) && trim($idemKey) !== '') ? substr(trim($idemKey), 0, 64) : null;
        $cacheKey = $cleanIdemKey !== null
            ? 'pos_idem:'.$request->user()->id.':'.$cleanIdemKey
            : null;

        if ($cacheKey !== null && ! Cache::add($cacheKey, true, now()->addMinutes(10))) {
            $existing = Transaction::where('idempotency_key', $cleanIdemKey)->first();
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Transaksi sudah diproses.', 'transaction_id' => $existing?->id], 200);
            }

            return ($existing
                ? redirect()->route('transactions.show', $existing)
                : redirect()->route('pos.index'))
                ->with('info', 'Transaksi sudah diproses (mencegah duplikasi).');
        }

        try {
            $payload = $request->validated();
            if ($cleanIdemKey !== null) {
                $payload['idempotency_key'] = $cleanIdemKey;
            }
            $transaction = $this->transactionService->create($payload, $request->user());
        } catch (PaymentRequiredException $e) {
            if ($cacheKey !== null) {
                Cache::forget($cacheKey);
            }
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'payment_required',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->withErrors(['payment_status' => $e->getMessage()]);
        } catch (\Throwable $e) {
            if ($cacheKey !== null) {
                Cache::forget($cacheKey);
            }
            throw $e;
        }

        return redirect()
            ->route('pos.index')
            ->with('success', __('pos.transaction_created')." ({$transaction->invoice_number})");
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);

        return view('transactions.show', compact('transaction'));
    }

    public function edit(Transaction $transaction): View
    {
        Gate::authorize('edit', $transaction);

        $transaction->load(['items', 'customer', 'vehicleType.basePriceService', 'washer', 'cashier']);

        $existingServiceIds = $transaction->items->pluck('service_id')->filter()->unique()->values()->all();

        $vehicleTypes = VehicleType::with('basePriceService')
            ->where(function ($q) use ($transaction): void {
                $q->where('is_active', true);
                if ($transaction->vehicle_type_id) {
                    $q->orWhere('id', $transaction->vehicle_type_id);
                }
            })
            ->orderBy('name')
            ->get();

        $services = Service::with(['vehicleType', 'servicePrices'])
            ->where(function ($q) use ($existingServiceIds): void {
                $q->where('is_active', true);
                if (! empty($existingServiceIds)) {
                    $q->orWhereIn('id', $existingServiceIds);
                }
            })
            ->orderBy('is_addon')
            ->orderBy('name')
            ->get();

        $washers = Washer::query()
            ->where(function ($q) use ($transaction): void {
                $q->where('is_active', true);
                if ($transaction->washer_id) {
                    $q->orWhere('id', $transaction->washer_id);
                }
            })
            ->orderBy('name')
            ->get();

        $customers = Customer::orderBy('name')->limit(100)->get();
        if ($transaction->customer && ! $customers->contains('id', $transaction->customer_id)) {
            $customers->push($transaction->customer);
            $customers = $customers->sortBy('name')->values();
        }

        $customersJson = $customers->map(fn (Customer $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'plate_number' => $c->plate_number,
            'vehicle_type_id' => $c->vehicle_type_id,
        ])->values();

        $vehiclePriceMap = $vehicleTypes
            ->pluck('price', 'id')
            ->map(fn ($p) => (int) $p)
            ->all();

        $priceMap = [];
        foreach ($services as $service) {
            $priceMap[$service->id] = [
                'default' => (int) $service->price,
                'is_addon' => (bool) $service->is_addon,
                'by_vehicle' => $service->servicePrices
                    ->where('is_active', true)
                    ->pluck('price', 'vehicle_type_id')
                    ->map(fn ($p) => (int) $p)
                    ->all(),
            ];
        }

        $addonPresets = $services
            ->where('is_addon', true)
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => (int) $service->price,
                'by_vehicle' => $service->servicePrices
                    ->where('is_active', true)
                    ->pluck('price', 'vehicle_type_id')
                    ->map(fn ($p) => (int) $p)
                    ->all(),
            ])
            ->values()
            ->all();

        $initialServiceItems = [];
        $initialCustomAddons = [];
        $baseWashSkipped = false;
        $expectedBaseWashName = $transaction->vehicleType ? 'Cuci '.$transaction->vehicleType->name : null;

        foreach ($transaction->items as $item) {
            if ($item->service_id !== null) {
                $initialServiceItems[$item->service_id] = ($initialServiceItems[$item->service_id] ?? 0) + (int) $item->quantity;

                continue;
            }

            if (
                ! $baseWashSkipped
                && ! $item->is_deduction
                && $expectedBaseWashName !== null
                && $item->service_name === $expectedBaseWashName
                && (int) $item->quantity === 1
            ) {
                $baseWashSkipped = true;

                continue;
            }

            $initialCustomAddons[] = [
                'type' => $item->is_deduction ? 'deduction' : 'addon',
                'name' => $item->service_name,
                'price' => abs((int) $item->unit_price),
                'quantity' => max(1, (int) $item->quantity),
            ];
        }

        return view('transactions.edit', compact(
            'transaction',
            'vehicleTypes',
            'vehiclePriceMap',
            'services',
            'addonPresets',
            'washers',
            'customers',
            'customersJson',
            'priceMap',
            'initialServiceItems',
            'initialCustomAddons'
        ));
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('edit', $transaction);

        $updated = $this->transactionService->update(
            transaction: $transaction,
            data: $request->validated(),
            actor: $request->user()
        );

        return redirect()
            ->route('transactions.show', $updated)
            ->with('success', __('pos.transaction_updated')." ({$updated->invoice_number})");
    }

    public function receipt(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load(['items', 'customer', 'vehicleType', 'washer', 'cashier']);

        return view('transactions.receipt', compact('transaction'));
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'wash_status' => ['required', 'string', 'in:waiting,washing,ready,completed'],
            'allow_unpaid_completion' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->transactionService->updateWashStatus(
                transaction: $transaction,
                status: $validated['wash_status'],
                actor: $request->user(),
                allowUnpaidCompletion: $request->boolean('allow_unpaid_completion'),
                reason: $validated['reason'] ?? null
            );
        } catch (PaymentRequiredException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'payment_required',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['wash_status' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('pos.status_updated'),
                'wash_status' => $transaction->fresh()->wash_status,
            ]);
        }

        return back()->with('success', __('pos.status_updated'));
    }

    public function markPaid(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:cash,qris,transfer,debit'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->transactionService->markPaid(
            transaction: $transaction,
            paymentMethod: $validated['payment_method'] ?? null,
            actor: $request->user(),
            reason: $validated['reason'] ?? null
        );

        return back()->with('success', __('pos.payment_updated'));
    }

    public function addAddon(StoreTransactionAddonRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('update', $transaction);

        $validated = $request->validated();

        $this->transactionService->addCustomAddon(
            transaction: $transaction,
            data: $validated,
            actor: $request->user()
        );

        $message = ($validated['type'] ?? 'addon') === 'deduction'
            ? __('pos.deduction_added')
            : __('pos.addon_added');

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'redirect_to' => ['nullable', 'string', 'in:pos,transactions'],
        ]);

        $this->transactionService->delete($transaction, $request->user(), $validated['reason']);

        if (($validated['redirect_to'] ?? null) === 'pos') {
            return redirect()
                ->route('pos.index')
                ->with('success', __('pos.queue_deleted'));
        }

        return redirect()
            ->route('transactions.index')
            ->with('success', __('app.deleted_successfully'));
    }
}
