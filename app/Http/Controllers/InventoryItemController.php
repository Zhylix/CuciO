<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $items = InventoryItem::with('supplier')
            ->orderBy('name')
            ->paginate(20);

        return view('inventory.index', compact('items'));
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryItem::class);

        $suppliers = Supplier::orderBy('name')->get();

        return view('inventory.form', [
            'item' => new InventoryItem(['unit' => 'ml', 'is_active' => true]),
            'suppliers' => $suppliers,
        ]);
    }

    public function store(StoreInventoryItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $data = $request->validated();
        $data['sku'] = strtoupper($data['sku']);
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image_path'] = ImageStorage::store($request->file('image'), 'inventory-items');
        }
        unset($data['image']);

        InventoryItem::create($data);

        return redirect()->route('inventory-items.index')->with('success', __('app.saved_successfully'));
    }

    public function edit(InventoryItem $inventoryItem): View
    {
        Gate::authorize('update', $inventoryItem);

        $suppliers = Supplier::orderBy('name')->get();

        return view('inventory.form', [
            'item' => $inventoryItem,
            'suppliers' => $suppliers,
        ]);
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventoryItem): RedirectResponse
    {
        Gate::authorize('update', $inventoryItem);

        $data = $request->validated();
        $data['sku'] = strtoupper($data['sku']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['image_path'] = ImageStorage::replace(
            $inventoryItem->image_path,
            $request->file('image'),
            $request->boolean('remove_image'),
            'inventory-items'
        );
        unset($data['image'], $data['remove_image']);

        $inventoryItem->update($data);

        return redirect()->route('inventory-items.index')->with('success', __('app.updated_successfully'));
    }

    public function destroy(InventoryItem $inventoryItem): RedirectResponse
    {
        Gate::authorize('delete', $inventoryItem);

        $inventoryItem->delete();

        return redirect()->route('inventory-items.index')->with('success', __('app.deleted_successfully'));
    }

    public function history(InventoryItem $inventoryItem): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $movements = $inventoryItem->movements()
            ->with('user')
            ->latest('moved_at')
            ->latest('id')
            ->paginate(25);

        return view('inventory.history', compact('inventoryItem', 'movements'));
    }
}
