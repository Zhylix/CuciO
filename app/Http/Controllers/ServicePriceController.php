<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServicePrice\StoreServicePriceRequest;
use App\Http\Requests\ServicePrice\UpdateServicePriceRequest;
use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\ServicePriceRequest;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServicePriceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ServicePrice::class);

        $servicePrices = ServicePrice::with(['service', 'vehicleType'])
            ->orderBy('service_id')
            ->orderBy('vehicle_type_id')
            ->paginate(20);

        $services = Service::where('is_active', true)->orderBy('name')->get();
        $vehicleTypes = VehicleType::where('is_active', true)->orderBy('name')->get();

        return view('service-prices.index', compact('servicePrices', 'services', 'vehicleTypes'));
    }

    public function store(StoreServicePriceRequest $request): RedirectResponse
    {
        Gate::authorize('create', ServicePrice::class);

        $validated = $request->validated();
        $user = $request->user();

        if (! $user->isOwner()) {
            $service = Service::findOrFail($validated['service_id']);

            ServicePriceRequest::create([
                'service_id' => $service->id,
                'vehicle_type_id' => $validated['vehicle_type_id'],
                'action' => 'update_price',
                'requested_by' => $user->id,
                'current_price' => $service->price,
                'proposed_price' => (int) $validated['price'],
                'reason' => $validated['reason'] ?? 'Pengajuan tarif baru per jenis kendaraan',
                'status' => 'pending',
            ]);

            return back()->with('success', __('app.price_request_submitted'));
        }

        ServicePrice::create([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', __('app.saved_successfully'));
    }

    public function update(UpdateServicePriceRequest $request, ServicePrice $servicePrice): RedirectResponse
    {
        Gate::authorize('update', $servicePrice);

        $newPrice = (int) $request->validated('price');
        $priceChanged = $newPrice !== (int) $servicePrice->price;
        $user = $request->user();

        if ($priceChanged && ! $user->isOwner()) {
            ServicePriceRequest::create([
                'service_id' => $servicePrice->service_id,
                'vehicle_type_id' => $servicePrice->vehicle_type_id,
                'requested_by' => $user->id,
                'current_price' => $servicePrice->price,
                'proposed_price' => $newPrice,
                'reason' => $request->validated('reason'),
                'status' => 'pending',
            ]);

            $servicePrice->update(['is_active' => $request->boolean('is_active', true)]);

            return back()->with('success', __('app.price_request_submitted'));
        }

        $servicePrice->update([
            'price' => $newPrice,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', __('app.updated_successfully'));
    }

    public function destroy(ServicePrice $servicePrice): RedirectResponse
    {
        Gate::authorize('delete', $servicePrice);

        $user = auth()->user();

        if ($user && ! $user->isOwner()) {
            $validatedReason = request()->validate([
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            ServicePriceRequest::create([
                'service_id' => $servicePrice->service_id,
                'vehicle_type_id' => $servicePrice->vehicle_type_id,
                'action' => 'delete_price',
                'requested_by' => $user->id,
                'current_price' => $servicePrice->price,
                'proposed_price' => (int) ($servicePrice->service?->price ?? 0),
                'reason' => $validatedReason['reason'] ?? 'Pengajuan penghapusan tarif khusus kendaraan',
                'status' => 'pending',
            ]);

            return back()->with('success', __('app.price_request_submitted'));
        }

        $servicePrice->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
