<?php

namespace App\Http\Controllers;

use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $vehicleTypes = VehicleType::with('basePriceService')->orderBy('name')->paginate(20);

        return view('vehicle-types.index', compact('vehicleTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $this->normalizePrice($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:vehicle_types,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['nullable', 'integer', 'min:0'],
        ]);

        $price = (int) ($data['price'] ?? 0);
        unset($data['price']);
        $data['code'] = strtoupper($data['code']);
        $vehicleType = VehicleType::create($data);
        $vehicleType->syncBasePrice($price);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function update(Request $request, VehicleType $vehicleType): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $this->normalizePrice($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', Rule::unique('vehicle_types', 'code')->ignore($vehicleType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $price = (int) ($data['price'] ?? 0);
        unset($data['price']);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $vehicleType->update($data);
        $vehicleType->syncBasePrice($price);

        return back()->with('success', __('app.updated_successfully'));
    }

    private function normalizePrice(Request $request): void
    {
        $raw = $request->input('price');
        if ($raw === null || $raw === '' || is_int($raw)) {
            return;
        }

        $digits = preg_replace('/\D+/', '', (string) $raw);
        $request->merge(['price' => $digits === '' ? null : (int) $digits]);
    }

    public function destroy(VehicleType $vehicleType): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $vehicleType->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
