<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StoreStockMovementRequest;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $movements = StockMovement::with(['inventoryItem', 'user'])
            ->latest('moved_at')
            ->paginate(25);

        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('stock-movements.index', compact('movements', 'items'));
    }

    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $data = $request->validated();
        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        $this->inventoryService->recordMovement(
            item: $item,
            type: $data['type'],
            quantity: (float) $data['quantity'],
            actor: $request->user(),
            unitCost: isset($data['unit_cost']) ? (int) $data['unit_cost'] : null,
            notes: $data['notes'] ?? null
        );

        return redirect()->route('stock-movements.index')->with('success', __('app.saved_successfully'));
    }
}
