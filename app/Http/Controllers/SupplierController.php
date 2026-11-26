<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $suppliers = Supplier::orderBy('name')->paginate(20);

        return view('suppliers.index', compact('suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Supplier::create($data);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $supplier->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
