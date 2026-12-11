<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCustomAddonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_pos_page_renders_custom_addon_controls_in_cashier_and_queue(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'SUV', 'is_active' => true]);
        $vehicleType->syncBasePrice(50000);
        Service::factory()->create(['name' => 'Semir Ban', 'is_addon' => true, 'price' => 15000, 'is_active' => true]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'B 1111 ADD',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Tambah Add-on')
            ->assertSee('Semir Ban')
            ->assertSee('openAddonModal');
    }

    public function test_cashier_can_create_pos_transaction_with_vehicle_type_and_custom_addons(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'Sedan', 'is_active' => true]);
        $vehicleType->syncBasePrice(40000);
        $washer = Washer::factory()->create([
            'is_active' => true,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'washer_id' => $washer->id,
            'plate_number' => 'B 2345 ADD',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'custom_addons' => [
                ['name' => 'Vacuum Interior', 'price' => 'Rp 15.000', 'quantity' => 1],
                ['name' => 'Parfum Kabin', 'price' => 12500, 'quantity' => 2],
            ],
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $tx = Transaction::with('items')->where('plate_number', 'B 2345 ADD')->firstOrFail();

        // 40.000 + 15.000 + (12.500 * 2) = 80.000
        $this->assertSame(80000, $tx->subtotal);
        $this->assertSame(80000, $tx->total_amount);
        $this->assertSame(8000, $tx->washer_commission);
        $this->assertCount(3, $tx->items);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_id' => null,
            'service_name' => 'Vacuum Interior',
            'unit_price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_id' => null,
            'service_name' => 'Parfum Kabin',
            'unit_price' => 12500,
            'quantity' => 2,
            'subtotal' => 25000,
        ]);
    }

    public function test_cashier_can_create_pos_transaction_with_custom_addon_only_and_validates_invalid_input(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        // Invalid custom add-on (missing name / zero price) fails validation
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 3333 ERR',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'custom_addons' => [
                ['name' => 'Poles Kaca', 'price' => 0, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('custom_addons.0.price');

        $this->assertDatabaseCount('transactions', 0);

        // Valid custom-addon-only transaction succeeds
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 3333 OK',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'custom_addons' => [
                ['name' => 'Poles Kaca Jamur', 'price' => '35.000', 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 3333 OK')->firstOrFail();
        $this->assertSame(35000, $tx->subtotal);
        $this->assertSame(35000, $tx->total_amount);
    }

    public function test_cashier_can_add_custom_addon_to_active_queue_transaction_and_recalculates_totals(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'MPV', 'is_active' => true]);
        $vehicleType->syncBasePrice(50000);
        $washer = Washer::factory()->create([
            'is_active' => true,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'washer_id' => $washer->id,
            'plate_number' => 'B 4444 QUE',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 4444 QUE')->firstOrFail();
        $this->assertSame(50000, $tx->total_amount);
        $this->assertSame(5000, $tx->washer_commission);

        $this->actingAs($cashier)->from(route('pos.index'))
            ->post(route('transactions.addons.store', $tx), [
                'name' => 'Semir Ban Premium',
                'price' => 'Rp 20.000',
                'quantity' => 2,
            ])
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $tx->refresh();
        // 50.000 + (20.000 * 2) = 90.000
        $this->assertSame(90000, $tx->subtotal);
        $this->assertSame(90000, $tx->total_amount);
        $this->assertSame(9000, $tx->washer_commission);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_id' => null,
            'service_name' => 'Semir Ban Premium',
            'unit_price' => 20000,
            'quantity' => 2,
            'subtotal' => 40000,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Transaction::class,
            'subject_id' => $tx->id,
            'description' => 'transaction_addon_added',
        ]);
    }

    public function test_queue_addon_authorization_and_completed_paid_guard(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $vehicleType = VehicleType::factory()->create(['name' => 'Motor', 'is_active' => true]);
        $vehicleType->syncBasePrice(20000);

        // Past-day transaction: cashier forbidden, manager allowed
        $this->actingAs($manager)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'B 5555 OLD',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ])->assertRedirect(route('pos.index'));

        $pastTx = Transaction::where('plate_number', 'B 5555 OLD')->firstOrFail();
        $pastTx->update(['transaction_at' => now('Asia/Jakarta')->subDay()]);

        $this->actingAs($cashier)->post(route('transactions.addons.store', $pastTx), [
            'name' => 'Semir Ban',
            'price' => 10000,
            'quantity' => 1,
        ])->assertForbidden();

        $this->actingAs($manager)->post(route('transactions.addons.store', $pastTx), [
            'name' => 'Semir Ban',
            'price' => 10000,
            'quantity' => 1,
        ])->assertRedirect();

        $this->assertSame(30000, $pastTx->fresh()->total_amount);

        // Completed & paid transaction rejects new add-on
        $pastTx->update([
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'completed_at' => now(),
        ]);

        $this->actingAs($manager)->post(route('transactions.addons.store', $pastTx), [
            'name' => 'Tambahan Telat',
            'price' => 15000,
            'quantity' => 1,
        ])->assertSessionHasErrors('name');
    }

    public function test_cashier_can_create_pos_transaction_with_service_deduction_and_rejects_excessive_deduction(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'SUV', 'is_active' => true]);
        $vehicleType->syncBasePrice(50000);

        $washer = Washer::factory()->create([
            'is_active' => true,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        // Deduction-only without any base service/add-on is rejected
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 6666 ERR',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'custom_addons' => [
                ['type' => 'deduction', 'name' => 'Tidak Vacuum', 'price' => 10000, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('items');

        // Deduction exceeding positive subtotal is rejected
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'B 6667 ERR',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'custom_addons' => [
                ['type' => 'deduction', 'name' => 'Potongan Kebesaran', 'price' => 60000, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('custom_addons');

        // Valid vehicle wash + add-on + service deduction
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'washer_id' => $washer->id,
            'plate_number' => 'B 6668 DED',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'custom_addons' => [
                ['type' => 'addon', 'name' => 'Poles Kaca', 'price' => 'Rp 20.000', 'quantity' => 1],
                ['type' => 'deduction', 'name' => 'Tidak Vacuum', 'price' => 'Rp 10.000', 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $tx = Transaction::with('items')->where('plate_number', 'B 6668 DED')->firstOrFail();

        // 50.000 + 20.000 - 10.000 = 60.000; 10% washer commission = 6.000
        $this->assertSame(60000, $tx->subtotal);
        $this->assertSame(60000, $tx->total_amount);
        $this->assertSame(6000, $tx->washer_commission);
        $this->assertSame(6000, (int) $tx->items->sum('commission_amount'));

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_id' => null,
            'service_name' => 'Tidak Vacuum',
            'is_deduction' => true,
            'unit_price' => -10000,
            'quantity' => 1,
            'subtotal' => -10000,
            'commission_amount' => 0,
        ]);

        $this->actingAs($cashier)->get(route('transactions.show', $tx))
            ->assertOk()
            ->assertSee('Tidak Vacuum')
            ->assertSee('-Rp 10.000');
    }

    public function test_cashier_can_add_service_deduction_to_active_queue_transaction(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $vehicleType = VehicleType::factory()->create(['name' => 'Sedan', 'is_active' => true]);
        $vehicleType->syncBasePrice(45000);

        $washer = Washer::factory()->create([
            'is_active' => true,
            'commission_type' => 'percentage',
            'commission_value' => 10,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vehicleType->id,
            'washer_id' => $washer->id,
            'plate_number' => 'B 7777 DED',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 7777 DED')->firstOrFail();

        // Deduction exceeding current total is rejected
        $this->actingAs($cashier)->from(route('pos.index'))
            ->post(route('transactions.addons.store', $tx), [
                'type' => 'deduction',
                'name' => 'Potongan Berlebih',
                'price' => 50000,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('price');

        // Valid deduction reduces subtotal, total, and washer commission
        $this->actingAs($cashier)->from(route('pos.index'))
            ->post(route('transactions.addons.store', $tx), [
                'type' => 'deduction',
                'name' => 'Tidak Semir Ban',
                'price' => 'Rp 5.000',
                'quantity' => 1,
            ])
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $tx->refresh();
        // 45.000 - 5.000 = 40.000; 10% commission = 4.000
        $this->assertSame(40000, $tx->subtotal);
        $this->assertSame(40000, $tx->total_amount);
        $this->assertSame(4000, $tx->washer_commission);
        $this->assertSame(4000, (int) $tx->items()->sum('commission_amount'));

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_name' => 'Tidak Semir Ban',
            'is_deduction' => true,
            'unit_price' => -5000,
            'subtotal' => -5000,
            'commission_amount' => 0,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Transaction::class,
            'subject_id' => $tx->id,
            'description' => 'transaction_deduction_added',
        ]);

        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Tidak Semir Ban')
            ->assertSee('Potongan');
    }
}
