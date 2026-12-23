<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\ServiceRecipe;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\RolePermissionService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class TransactionEditAndBackdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_transactions_index_shows_add_button_to_pos_and_edit_only_for_owner_or_manager(): void
    {
        $owner = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $owner->assignRole('owner');

        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'SUV', 'is_active' => true]);
        $vehicleType->syncBasePrice(50000);

        $tx = app(TransactionService::class)->create([
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'B 1234 XYZ',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'wash_status' => 'completed',
        ], $owner);

        $this->actingAs($owner)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee(route('pos.index'))
            ->assertSee('Tambah Transaksi')
            ->assertSee(route('transactions.edit', $tx));

        $this->actingAs($cashier)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee(route('pos.index'))
            ->assertDontSee(route('transactions.edit', $tx));
    }

    public function test_owner_can_edit_past_completed_transaction_with_recalculation_inventory_and_audit(): void
    {
        $owner = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $owner->assignRole('owner');

        $vtSmall = VehicleType::factory()->create(['name' => 'City Car', 'is_active' => true]);
        $vtSmall->syncBasePrice(40000);
        $vtLarge = VehicleType::factory()->create(['name' => 'SUV', 'is_active' => true]);
        $vtLarge->syncBasePrice(60000);

        $washer = Washer::factory()->create([
            'is_active' => true,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        $customerOld = Customer::factory()->create(['name' => 'Pelanggan Lama', 'visit_count' => 0]);
        $customerNew = Customer::factory()->create(['name' => 'Pelanggan Baru', 'visit_count' => 0]);

        $shampoo = InventoryItem::factory()->create([
            'name' => 'Shampoo',
            'current_stock' => 100,
            'unit' => 'ml',
        ]);

        $service = Service::factory()->create([
            'name' => 'Wax Body',
            'price' => 25000,
            'is_addon' => false,
            'is_active' => true,
        ]);

        ServiceRecipe::create([
            'service_id' => $service->id,
            'inventory_item_id' => $shampoo->id,
            'quantity_used' => 10,
        ]);

        $originalDate = now('Asia/Jakarta')->subDays(5)->toDateString();
        $correctedDate = now('Asia/Jakarta')->subDays(3)->toDateString();

        $tx = app(TransactionService::class)->create([
            'transaction_at' => $originalDate,
            'vehicle_type_id' => $vtSmall->id,
            'washer_id' => $washer->id,
            'customer_id' => $customerOld->id,
            'plate_number' => 'B 1111 AAA',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'wash_status' => 'completed',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ], $owner);

        $originalInvoice = $tx->invoice_number;
        $this->assertEquals(90.0, (float) $shampoo->fresh()->current_stock);
        $this->assertEquals(1, $customerOld->fresh()->visit_count);

        $this->actingAs($owner)
            ->get(route('transactions.edit', $tx))
            ->assertOk()
            ->assertSee($originalInvoice);

        $response = $this->actingAs($owner)
            ->put(route('transactions.update', $tx), [
                'transaction_at' => $correctedDate,
                'vehicle_type_id' => $vtLarge->id,
                'washer_id' => $washer->id,
                'customer_id' => $customerNew->id,
                'plate_number' => 'B 9999 ZZZ',
                'wash_status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'qris',
                'discount_amount' => '10000',
                'discount_reason' => 'Diskon koreksi pelanggan tetap',
                'notes' => 'Diperbaiki oleh owner',
                'edit_reason' => 'Salah input tipe kendaraan dan tanggal transaksi',
                'items' => [
                    ['service_id' => $service->id, 'quantity' => 2],
                ],
                'custom_addons' => [
                    ['type' => 'addon', 'name' => 'Semir Ban', 'price' => '15000', 'quantity' => 1],
                ],
            ]);

        $response->assertRedirect(route('transactions.show', $tx));

        $tx->refresh();
        $this->assertSame($originalInvoice, $tx->invoice_number);
        $this->assertSame($correctedDate, $tx->transaction_at->copy()->timezone('Asia/Jakarta')->toDateString());
        $this->assertSame('B 9999 ZZZ', $tx->plate_number);
        $this->assertSame($vtLarge->id, $tx->vehicle_type_id);
        $this->assertSame($customerNew->id, $tx->customer_id);
        $this->assertSame('qris', $tx->payment_method);
        // 60000 (SUV) + 50000 (2x Wax Body) + 15000 (Semir Ban) = 125000
        $this->assertSame(125000, $tx->subtotal);
        $this->assertSame(10000, $tx->discount_amount);
        $this->assertSame(115000, $tx->total_amount);
        $this->assertSame(11500, $tx->washer_commission);

        // Customer visit counts updated
        $this->assertEquals(0, $customerOld->fresh()->visit_count);
        $this->assertEquals(1, $customerNew->fresh()->visit_count);

        // Inventory reconciled: 100 - 10 (initial) - 10 (delta for qty 2) = 80
        $this->assertEquals(80.0, (float) $shampoo->fresh()->current_stock);

        // Activity log recorded
        $activity = Activity::query()
            ->where('subject_type', Transaction::class)
            ->where('subject_id', $tx->id)
            ->where('description', 'transaction_edited')
            ->latest('id')
            ->first();
        $this->assertNotNull($activity);
        $this->assertSame('Salah input tipe kendaraan dan tanggal transaksi', $activity->properties['reason']);

        // Subsequent void restores the exact net deducted stock (back to 100)
        app(TransactionService::class)->delete($tx, $owner, 'Batal transaksi setelah edit');
        $this->assertEquals(100.0, (float) $shampoo->fresh()->current_stock);
    }

    public function test_cashier_cannot_edit_transaction(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'Sedan', 'is_active' => true]);
        $vehicleType->syncBasePrice(45000);

        $tx = app(TransactionService::class)->create([
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'D 2222 BBB',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ], $cashier);

        $this->actingAs($cashier)
            ->get(route('transactions.edit', $tx))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->put(route('transactions.update', $tx), [
                'transaction_at' => now('Asia/Jakarta')->toDateString(),
                'vehicle_type_id' => $vehicleType->id,
                'wash_status' => 'waiting',
                'payment_status' => 'unpaid',
                'payment_method' => 'cash',
                'edit_reason' => 'Coba edit sebagai kasir',
            ])
            ->assertForbidden();
    }

    public function test_edit_requires_reason_and_rejects_future_date(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $vehicleType = VehicleType::factory()->create(['name' => 'Sedan', 'is_active' => true]);
        $vehicleType->syncBasePrice(45000);

        $tx = app(TransactionService::class)->create([
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'B 5555 CCC',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'wash_status' => 'completed',
        ], $manager);

        $this->actingAs($manager)
            ->put(route('transactions.update', $tx), [
                'transaction_at' => now('Asia/Jakarta')->addDays(2)->toDateString(),
                'vehicle_type_id' => $vehicleType->id,
                'wash_status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'edit_reason' => 'abc',
            ])
            ->assertSessionHasErrors(['transaction_at', 'edit_reason']);
    }
}
