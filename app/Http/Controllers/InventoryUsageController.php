<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StoreInventoryUsageRequest;
use App\Models\InventoryItem;
use App\Models\InventoryUsage;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryUsageController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $usages = InventoryUsage::with(['inventoryItem', 'user'])
            ->latest('usage_date')
            ->latest('id')
            ->paginate(20);

        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('inventory-operations.usages', compact('usages', 'items'));
    }

    public function store(StoreInventoryUsageRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $this->inventoryService->recordUsage($request->validated(), $request->user());

        return redirect()->route('inventory-usages.index')->with('success', __('app.saved_successfully'));
    }
}
