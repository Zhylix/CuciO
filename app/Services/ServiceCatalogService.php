<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\ServicePriceRequest;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceCatalogService
{
    public function createService(array $data, ?User $actor = null): Service
    {
        return DB::transaction(function () use ($data, $actor): Service {
            $imagePath = ($data['image'] ?? null) instanceof UploadedFile
                ? ImageStorage::store($data['image'], 'services')
                : null;

            $requiresApproval = $actor !== null && ! $actor->isOwner();

            $service = Service::create([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'is_addon' => (bool) ($data['is_addon'] ?? false),
                'price' => (int) $data['price'],
                'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 30),
                'description' => $data['description'] ?? null,
                'image_path' => $imagePath,
                'is_active' => $requiresApproval ? false : (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncRecipes($service, $data['recipes'] ?? []);

            if ($requiresApproval) {
                ServicePriceRequest::create([
                    'service_id' => $service->id,
                    'action' => 'activate_service',
                    'requested_by' => $actor->id,
                    'current_price' => 0,
                    'proposed_price' => (int) $data['price'],
                    'reason' => $data['price_change_reason'] ?? 'Pengajuan layanan baru oleh Manager',
                    'status' => 'pending',
                ]);
            }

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
            $imagePath = ImageStorage::replace(
                $service->image_path,
                ($data['image'] ?? null) instanceof UploadedFile ? $data['image'] : null,
                (bool) ($data['remove_image'] ?? false),
                'services'
            );

            $hasPendingActivation = ! $actor->isOwner() && $service->priceRequests()
                ->where('action', 'activate_service')
                ->where('status', 'pending')
                ->exists();

            $service->update([
                'name' => $data['name'],
                'code' => strtoupper($data['code']),
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'is_addon' => (bool) ($data['is_addon'] ?? false),
                'price' => ($priceChanged && ! $actor->isOwner()) ? $service->price : $newPrice,
                'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 30),
                'description' => $data['description'] ?? null,
                'image_path' => $imagePath,
                'is_active' => $hasPendingActivation ? $service->is_active : (bool) ($data['is_active'] ?? true),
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

        return DB::transaction(function () use ($request, $reviewer, $note): ServicePriceRequest {
            $lockedRequest = ServicePriceRequest::lockForUpdate()->findOrFail($request->id);

            if ($lockedRequest->status !== 'pending') {
                return $lockedRequest;
            }

            $action = $lockedRequest->action ?? 'update_price';
            $service = $lockedRequest->service;

            if ($action === 'delete_price' && $lockedRequest->vehicle_type_id) {
                ServicePrice::query()
                    ->where('service_id', $lockedRequest->service_id)
                    ->where('vehicle_type_id', $lockedRequest->vehicle_type_id)
                    ->delete();
            } elseif ($action === 'activate_service') {
                if (! $service) {
                    throw ValidationException::withMessages([
                        'service' => 'Layanan terkait sudah dihapus dan tidak dapat diaktifkan.',
                    ]);
                }

                $service->update([
                    'price' => $lockedRequest->proposed_price,
                    'is_active' => true,
                ]);
            } elseif ($lockedRequest->vehicle_type_id) {
                ServicePrice::updateOrCreate(
                    [
                        'service_id' => $lockedRequest->service_id,
                        'vehicle_type_id' => $lockedRequest->vehicle_type_id,
                    ],
                    [
                        'price' => $lockedRequest->proposed_price,
                        'is_active' => true,
                    ]
                );
            } else {
                if (! $service) {
                    throw ValidationException::withMessages([
                        'service' => 'Layanan terkait sudah dihapus dan tidak dapat diperbarui.',
                    ]);
                }

                $service->update([
                    'price' => $lockedRequest->proposed_price,
                ]);
            }

            $lockedRequest->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);

            return $lockedRequest->refresh();
        });
    }

    public function rejectPriceRequest(ServicePriceRequest $request, User $reviewer, ?string $note = null): ServicePriceRequest
    {
        if (! $reviewer->isOwner()) {
            throw new AuthorizationException(__('app.unauthorized'));
        }

        return DB::transaction(function () use ($request, $reviewer, $note): ServicePriceRequest {
            $lockedRequest = ServicePriceRequest::lockForUpdate()->findOrFail($request->id);

            if ($lockedRequest->status !== 'pending') {
                return $lockedRequest;
            }

            $lockedRequest->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);

            return $lockedRequest->refresh();
        });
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
