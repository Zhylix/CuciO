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

        $vehicleTypes = VehicleType::orderBy('name')->paginate(20);

        return view('vehicle-types.index', compact('vehicleTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:vehicle_types,code'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $data['code'] = strtoupper($data['code']);
        VehicleType::create($data);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function update(Request $request, VehicleType $vehicleType): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', Rule::unique('vehicle_types', 'code')->ignore($vehicleType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $vehicleType->update($data);

        return back()->with('success', __('app.updated_successfully'));
    }

    public function destroy(VehicleType $vehicleType): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $vehicleType->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
