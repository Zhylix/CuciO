<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\ServicePriceRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1PriceDiscountIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_cashier_cannot_give_discount_above_20_percent_and_requires_reason_when_discount_positive(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        // Discount > 0 without reason fails validation with Indonesian message
        $resNoReason = $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1234 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 10000,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ]);
        $resNoReason->assertSessionHasErrors('discount_reason');
        $this->assertStringContainsString(
            'Alasan diskon wajib diisi',
            session('errors')->first('discount_reason')
        );

        // Discount > 20% fails validation for cashier
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1234 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 25000,
            'discount_reason' => 'Diskon sepihak kasir',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('discount_amount');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_cashier_can_give_discount_up_to_20_percent_with_valid_reason_and_cannot_spoof_approver(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $service = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        // Even if cashier sends discount_approved_by in POST, it is ignored (stays null)
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1234 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 20000,
            'discount_reason' => 'Promo cuci reguler 20%',
            'discount_approved_by' => $owner->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('transactions', [
            'plate_number' => 'B 1234 XYZ',
            'subtotal' => 100000,
            'discount_amount' => 20000,
            'discount_reason' => 'Promo cuci reguler 20%',
            'discount_approved_by' => null,
            'total_amount' => 80000,
        ]);

        // Cashier cannot bypass >20% limit even by spoofing discount_approved_by in POST
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1235 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 30000,
            'discount_reason' => 'Coba spoof approver',
            'discount_approved_by' => $owner->id,
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('discount_amount');
    }

    public function test_manager_cannot_give_100_percent_discount_but_can_approve_above_20_percent(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $service = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        // 100% discount rejected with validation error for manager
        $this->actingAs($manager)->post(route('transactions.store'), [
            'plate_number' => 'B 2222 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 100000,
            'discount_reason' => 'Gratis oleh manager',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('discount_amount');

        // 50% discount succeeds for manager and records discount_approved_by
        $this->actingAs($manager)->post(route('transactions.store'), [
            'plate_number' => 'B 2222 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 50000,
            'discount_reason' => 'Kompensasi keterlambatan cuci',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 2222 XYZ')->firstOrFail();
        $this->assertSame(50000, $tx->total_amount);
        $this->assertSame($manager->id, $tx->discount_approved_by);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Transaction::class,
            'subject_id' => $tx->id,
            'description' => 'discount_override',
        ]);
    }

    public function test_manager_service_price_store_delete_and_service_store_go_through_approval_workflow(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $service = Service::factory()->create(['price' => 50000, 'is_active' => true]);
        $vt = VehicleType::factory()->create(['is_active' => true]);
        $vt2 = VehicleType::factory()->create(['is_active' => true]);

        // 1. Add-on price <= 0 is rejected (main services follow vehicle type pricing)
        $this->actingAs($owner)->post(route('services.store'), [
            'name' => 'Layanan Gratis',
            'code' => 'FREE-01',
            'is_addon' => 1,
            'price' => 0,
            'estimated_minutes' => 30,
        ])->assertSessionHasErrors('price');

        $this->actingAs($owner)->post(route('service-prices.store'), [
            'service_id' => $service->id,
            'vehicle_type_id' => $vt->id,
            'price' => 0,
        ])->assertSessionHasErrors('price');

        // 2. Manager creating ServicePrice creates pending request instead of direct row
        $this->actingAs($manager)->post(route('service-prices.store'), [
            'service_id' => $service->id,
            'vehicle_type_id' => $vt->id,
            'price' => 65000,
            'reason' => 'Tarif baru SUV',
        ])->assertRedirect();

        $this->assertDatabaseMissing('service_prices', [
            'service_id' => $service->id,
            'vehicle_type_id' => $vt->id,
        ]);
        $reqCreate = ServicePriceRequest::where('service_id', $service->id)->where('vehicle_type_id', $vt->id)->firstOrFail();
        $this->assertSame('pending', $reqCreate->status);

        // Owner approves -> ServicePrice created
        $this->actingAs($owner)->post(route('price-requests.approve', $reqCreate))->assertRedirect();
        $this->assertDatabaseHas('service_prices', [
            'service_id' => $service->id,
            'vehicle_type_id' => $vt->id,
            'price' => 65000,
        ]);

        // 3. Manager deleting ServicePrice creates pending delete_price request instead of direct delete
        $priceRow = ServicePrice::where('service_id', $service->id)->where('vehicle_type_id', $vt->id)->firstOrFail();
        $this->actingAs($manager)->delete(route('service-prices.destroy', $priceRow))->assertRedirect();
        $this->assertDatabaseHas('service_prices', ['id' => $priceRow->id, 'deleted_at' => null]);

        $reqDelete = ServicePriceRequest::where('action', 'delete_price')->firstOrFail();
        $this->actingAs($owner)->post(route('price-requests.approve', $reqDelete))->assertRedirect();
        $this->assertSoftDeleted('service_prices', ['id' => $priceRow->id]);

        // 4. Manager creating new Service creates inactive service + pending activate_service request
        $this->actingAs($manager)->post(route('services.store'), [
            'name' => 'Detailing Premium',
            'code' => 'DET-01',
            'price' => 150000,
            'estimated_minutes' => 90,
            'is_active' => 1,
        ])->assertRedirect(route('services.index'));

        $newService = Service::where('code', 'DET-01')->firstOrFail();
        $this->assertFalse($newService->is_active);

        // Manager cannot bypass activation by calling services.update with is_active = 1 while pending
        $this->actingAs($manager)->put(route('services.update', $newService), [
            'name' => 'Detailing Premium',
            'code' => 'DET-01',
            'price' => 150000,
            'estimated_minutes' => 90,
            'is_active' => 1,
        ])->assertRedirect(route('services.index'));
        $this->assertFalse($newService->fresh()->is_active);

        $reqActivate = ServicePriceRequest::where('service_id', $newService->id)->where('action', 'activate_service')->firstOrFail();
        $this->actingAs($owner)->post(route('price-requests.approve', $reqActivate))->assertRedirect();
        $this->assertTrue($newService->fresh()->is_active);
    }

    public function test_inactive_master_data_or_inactive_service_vehicle_pair_is_rejected(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $inactiveService = Service::factory()->create(['is_active' => false, 'price' => 30000]);
        $inactiveWasher = Washer::factory()->create(['is_active' => false]);
        $inactiveVt = VehicleType::factory()->create(['is_active' => false]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 9999 ZZZ',
            'vehicle_type_id' => $inactiveVt->id,
            'washer_id' => $inactiveWasher->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $inactiveService->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors(['vehicle_type_id', 'washer_id', 'items.0.service_id']);

        // Active service with deactivated ServicePrice for vehicle type is rejected
        $activeService = Service::factory()->create(['is_active' => true, 'price' => 40000]);
        $activeVt = VehicleType::factory()->create(['is_active' => true]);
        ServicePrice::create([
            'service_id' => $activeService->id,
            'vehicle_type_id' => $activeVt->id,
            'price' => 55000,
            'is_active' => false,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 8888 ZZZ',
            'vehicle_type_id' => $activeVt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $activeService->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('items');
    }

    public function test_pos_idempotency_key_prevents_duplicate_transaction_on_double_submit(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 45000, 'is_active' => true]);
        $idemKey = '11111111-2222-3333-4444-555555555555';

        $payload = [
            '_idempotency_key' => $idemKey,
            'plate_number' => 'B 7777 IDM',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ];

        $this->actingAs($cashier)->post(route('transactions.store'), $payload)
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        // Second submit with same _idempotency_key (cache hit) redirects to existing transaction without creating duplicate
        $existing = Transaction::where('plate_number', 'B 7777 IDM')->firstOrFail();
        $this->actingAs($cashier)->post(route('transactions.store'), $payload)
            ->assertRedirect(route('transactions.show', $existing))
            ->assertSessionHas('info');

        $this->assertSame(1, Transaction::where('plate_number', 'B 7777 IDM')->count());

        // Simulated race / cache-miss: direct service call with same idempotency_key returns existing without duplicate
        $serviceRes = app(\App\Services\TransactionService::class)->create([
            'idempotency_key' => $idemKey,
            'plate_number' => 'B 7777 IDM',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ], $cashier);
        $this->assertSame($existing->id, $serviceRes->id);
        $this->assertSame(1, Transaction::where('plate_number', 'B 7777 IDM')->count());

        // Failed transaction midway rolls back & allows retrying with the same _idempotency_key
        $retryKey = '99999999-2222-3333-4444-555555555555';
        $this->actingAs($cashier)->post(route('transactions.store'), [
            '_idempotency_key' => $retryKey,
            'plate_number' => 'B 8888 IDM',
            'payment_status' => 'unpaid',
            'wash_status' => 'completed', // triggers PaymentRequiredException for cashier
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('payment_status');

        $this->assertSame(0, Transaction::where('plate_number', 'B 8888 IDM')->count());

        // Retry with same key after fixing payment_status succeeds cleanly
        $this->actingAs($cashier)->post(route('transactions.store'), [
            '_idempotency_key' => $retryKey,
            'plate_number' => 'B 8888 IDM',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertSame(1, Transaction::where('plate_number', 'B 8888 IDM')->count());
    }
}
