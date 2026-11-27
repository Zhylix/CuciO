<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\VehicleType;
use App\Rules\IndonesianPlateNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager', 'cashier']), 403);

        $customers = Customer::with('vehicleType')->orderBy('name')->paginate(20);
        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('name')->get();

        return view('customers.index', compact('customers', 'vehicleTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager', 'cashier']), 403);

        if ($request->filled('plate_number') && is_string($request->input('plate_number'))) {
            $request->merge([
                'plate_number' => IndonesianPlateNumber::normalize($request->input('plate_number')),
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'plate_number' => ['nullable', 'string', 'max:15', new IndonesianPlateNumber()],
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'is_member' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($data['plate_number'])) {
            $data['plate_number'] = IndonesianPlateNumber::normalize($data['plate_number']);
        }
        $data['is_member'] = $request->boolean('is_member');

        Customer::create($data);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $customer->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
