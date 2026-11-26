<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StoreInventoryPurchaseRequest;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryPurchaseController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $purchases = InventoryPurchase::with(['inventoryItem', 'supplier', 'user'])
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(20);

        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('inventory-operations.purchases', compact('purchases', 'items', 'suppliers'));
    }

    public function store(StoreInventoryPurchaseRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $this->inventoryService->recordPurchase($request->validated(), $request->user());

        return redirect()->route('inventory-purchases.index')->with('success', __('app.saved_successfully'));
    }
}
