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

        $vehicleTypes = VehicleType::with('basePriceService')
            ->get()
            ->sortBy('code', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('vehicle-types.index', compact('vehicleTypes'));
    }

    public function store(Request $request, \App\Services\ServiceCatalogService $catalogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasAnyRole(['owner', 'manager']), 403);

        $this->normalizePrice($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'unique:vehicle_types,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);

        $price = (int) ($data['price'] ?? 0);
        unset($data['price']);
        $data['code'] = strtoupper($data['code']);
        $vehicleType = VehicleType::create($data);

        if ($user->isOwner()) {
            $vehicleType->syncBasePrice($price);

            return back()->with('success', __('app.saved_successfully'));
        }

        $vehicleType->syncBasePrice(0);
        if ($price > 0 && $vehicleType->basePriceService) {
            $catalogService->submitPriceRequest(
                $vehicleType->basePriceService,
                $price,
                $user,
                'Pengajuan harga dasar tipe kendaraan baru'
            );

            return back()->with('success', __('app.price_request_submitted'));
        }

        return back()->with('success', __('app.saved_successfully'));
    }

    public function update(Request $request, VehicleType $vehicleType, \App\Services\ServiceCatalogService $catalogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasAnyRole(['owner', 'manager']), 403);

        $this->normalizePrice($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', Rule::unique('vehicle_types', 'code')->ignore($vehicleType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $currentPrice = $vehicleType->price;
        $price = (int) ($data['price'] ?? $currentPrice);
        unset($data['price']);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $vehicleType->update($data);

        if ($user->isOwner()) {
            $vehicleType->syncBasePrice($price);

            return back()->with('success', __('app.updated_successfully'));
        }

        if ($price !== $currentPrice) {
            if (! $vehicleType->basePriceService) {
                $vehicleType->syncBasePrice($currentPrice);
            }

            if ($vehicleType->basePriceService) {
                $catalogService->submitPriceRequest(
                    $vehicleType->basePriceService,
                    $price,
                    $user,
                    'Pengajuan perubahan harga dasar tipe kendaraan'
                );

                return back()->with('success', __('app.price_request_submitted'));
            }
        }

        return back()->with('success', __('app.updated_successfully'));
    }

    private function normalizePrice(Request $request): void
    {
        $raw = $request->input('price');
        if ($raw === null || $raw === '' || is_int($raw)) {
            return;
        }

        $parsed = \App\Support\Currency::parseIdr($raw);
        if ($parsed !== null) {
            $request->merge(['price' => $parsed]);
        }
    }

    public function destroy(VehicleType $vehicleType): RedirectResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['owner', 'manager']), 403);

        $vehicleType->delete();

        return back()->with('success', __('app.deleted_successfully'));
    }
}
