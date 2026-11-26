<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\ServicePriceRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ServiceCatalogService
{
    public function createService(array $data): Service
    {
        return DB::transaction(function () use ($data): Service {
            $service = Service::create([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'is_addon' => (bool) ($data['is_addon'] ?? false),
                'price' => (int) $data['price'],
                'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 30),
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncRecipes($service, $data['recipes'] ?? []);

            return $service;
        });
    }

    /**
     * Owner can update price directly; Manager price changes go through ServicePriceRequest.
     */
    public function updateService(Service $service, array $data, User $actor): array
    {
        return DB::transaction(function () use ($service, $data, $actor): array {
            $newPrice = (int) $data['price'];
            $priceChanged = $newPrice !== (int) $service->price;
            $priceRequestCreated = false;

            $service->update([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'is_addon' => (bool) ($data['is_addon'] ?? false),
                'price' => ($priceChanged && ! $actor->isOwner()) ? $service->price : $newPrice,
                'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 30),
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if (array_key_exists('recipes', $data)) {
                $this->syncRecipes($service, $data['recipes'] ?? []);
            }

            if ($priceChanged && ! $actor->isOwner()) {
                $this->submitPriceRequest($service, $newPrice, $actor, $data['price_change_reason'] ?? null);
                $priceRequestCreated = true;
            }

            return [
                'service' => $service->refresh(),
                'price_request_created' => $priceRequestCreated,
            ];
        });
    }

    public function submitPriceRequest(Service $service, int $proposedPrice, User $requester, ?string $reason = null): ServicePriceRequest
    {
        return ServicePriceRequest::create([
            'service_id' => $service->id,
            'requested_by' => $requester->id,
            'current_price' => $service->price,
            'proposed_price' => $proposedPrice,
            'reason' => $reason,
            'status' => 'pending',
        ]);
    }

    public function approvePriceRequest(ServicePriceRequest $request, User $reviewer, ?string $note = null): ServicePriceRequest
    {
        if (! $reviewer->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($request->status !== 'pending') {
            return $request;
        }

        return DB::transaction(function () use ($request, $reviewer, $note): ServicePriceRequest {
            if ($request->vehicle_type_id) {
                ServicePrice::updateOrCreate(
                    [
                        'service_id' => $request->service_id,
                        'vehicle_type_id' => $request->vehicle_type_id,
                    ],
                    [
                        'price' => $request->proposed_price,
                        'is_active' => true,
                    ]
                );
            } else {
                $request->service->update([
                    'price' => $request->proposed_price,
                ]);
            }

            $request->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);

            return $request->refresh();
        });
    }

    public function rejectPriceRequest(ServicePriceRequest $request, User $reviewer, ?string $note = null): ServicePriceRequest
    {
        if (! $reviewer->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        if ($request->status !== 'pending') {
            return $request;
        }

        $request->update([
            'status' => 'rejected',
            'reviewed_by' => $reviewer->id,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);

        return $request->refresh();
    }

    private function syncRecipes(Service $service, array $recipes): void
    {
        $service->recipes()->delete();

        foreach ($recipes as $recipe) {
            if (empty($recipe['inventory_item_id']) || (float) ($recipe['quantity_used'] ?? 0) <= 0) {
                continue;
            }

            $service->recipes()->create([
                'inventory_item_id' => $recipe['inventory_item_id'],
                'quantity_used' => (float) $recipe['quantity_used'],
            ]);
        }
    }
}
