<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StoreInventoryAdjustmentRequest;
use App\Models\InventoryAdjustment;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryAdjustmentController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $adjustments = InventoryAdjustment::with(['inventoryItem', 'user'])
            ->latest('adjustment_date')
            ->latest('id')
            ->paginate(20);

        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('inventory-operations.adjustments', compact('adjustments', 'items'));
    }

    public function store(StoreInventoryAdjustmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $this->inventoryService->recordAdjustment($request->validated(), $request->user());

        return redirect()->route('inventory-adjustments.index')->with('success', __('app.saved_successfully'));
    }
}
