<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServicePrice;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_transaction_resolves_service_price_per_vehicle_type_and_calculates_discount_and_total(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $suv = VehicleType::factory()->create(['name' => 'SUV', 'code' => 'SUV']);
        $washer = Washer::factory()->create(['commission_type' => 'percentage', 'commission_value' => 10]);

        $wash = Service::factory()->create(['name' => 'Snow Wash', 'price' => 40000]);
        $wax = Service::factory()->create(['name' => 'Body Wax', 'price' => 30000]);

        ServicePrice::create(['service_id' => $wash->id, 'vehicle_type_id' => $suv->id, 'price' => 60000, 'is_active' => true]);
        ServicePrice::create(['service_id' => $wax->id, 'vehicle_type_id' => $suv->id, 'price' => 50000, 'is_active' => true]);

        $response = $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 7777 SUV',
            'vehicle_type_id' => $suv->id,
            'washer_id' => $washer->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'discount_amount' => 15000,
            'discount_reason' => 'Diskon promo akhir pekan',
            'items' => [
                ['service_id' => $wash->id, 'quantity' => 1, 'washer_id' => $washer->id],
                ['service_id' => $wax->id, 'quantity' => 2, 'washer_id' => $washer->id],
            ],
        ]);

        $response->assertRedirect(route('pos.index'));

        // Subtotal = 60,000 + (50,000 * 2) = 160,000; Discount = 15,000; Total = 145,000
        $this->assertDatabaseHas('transactions', [
            'plate_number' => 'B 7777 SUV',
            'subtotal' => 160000,
            'discount_amount' => 15000,
            'total_amount' => 145000,
            'washer_commission' => 14500,
        ]);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 25000]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 1234 ABC',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 100000,
            'discount_reason' => 'Gratis pelanggan VIP',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('transactions', [
            'plate_number' => 'B 1234 ABC',
            'subtotal' => 25000,
            'discount_amount' => 25000,
            'total_amount' => 0,
        ]);
    }

    public function test_cashier_can_only_edit_todays_transaction_while_owner_and_manager_can_edit_any(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $todayTx = Transaction::create([
            'invoice_number' => 'INV-TODAY-01',
            'plate_number' => 'B 1000 NOW',
            'cashier_id' => $cashier->id,
            'wash_status' => 'waiting',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now(),
        ]);

        $yesterdayTx = Transaction::create([
            'invoice_number' => 'INV-OLD-01',
            'plate_number' => 'B 1000 OLD',
            'cashier_id' => $cashier->id,
            'wash_status' => 'waiting',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now()->subDay(),
        ]);

        $this->actingAs($cashier)
            ->patch(route('transactions.status', $todayTx), ['wash_status' => 'washing'])
            ->assertRedirect();

        $this->actingAs($cashier)
            ->patch(route('transactions.status', $yesterdayTx), ['wash_status' => 'washing'])
            ->assertForbidden();

        $this->actingAs($manager)
            ->patch(route('transactions.status', $yesterdayTx), ['wash_status' => 'washing'])
            ->assertRedirect();

        $this->actingAs($owner)
            ->patch(route('transactions.status', $yesterdayTx), ['wash_status' => 'ready'])
            ->assertRedirect();

        $this->assertSame('ready', $yesterdayTx->fresh()->wash_status);
    }

    public function test_printable_receipt_is_always_in_english(): void
    {
        $cashier = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $cashier->assignRole('cashier');

        $tx = Transaction::create([
            'invoice_number' => 'INV-RCP-01',
            'plate_number' => 'B 2026 RCP',
            'cashier_id' => $cashier->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'subtotal' => 50000,
            'discount_amount' => 5000,
            'total_amount' => 45000,
            'transaction_at' => now(),
        ]);

        $response = $this->actingAs($cashier)->get(route('transactions.receipt', $tx));

        $response->assertOk();
        $response->assertSee('Plate Number:');
        $response->assertSee('Payment Method');
        $response->assertSee('Print Receipt');
    }

    public function test_pos_allows_manual_calendar_date_and_displays_it_in_queue(): void
    {
        $cashier = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $cashier->assignRole('cashier');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 35000]);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('name="transaction_at"', false)
            ->assertSee('type="date"', false);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'transaction_at' => '2026-12-02',
            'plate_number' => 'B 4321 MAN',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 4321 MAN')->firstOrFail();

        $this->assertSame('2026-12-02', $tx->transaction_at->timezone('Asia/Jakarta')->toDateString());
        $this->assertSame('2026-12-02', $tx->paid_at?->timezone('Asia/Jakarta')->toDateString());
        $this->assertStringStartsWith('INV-20261202-', $tx->invoice_number);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('02 Des 2026');
    }

    public function test_pos_rejects_invalid_transaction_datetime(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 35000]);

        $this->actingAs($cashier)
            ->from(route('pos.index'))
            ->post(route('transactions.store'), [
                'transaction_at' => 'bukan-tanggal',
                'plate_number' => 'B 9999 ERR',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'items' => [
                    ['service_id' => $service->id, 'quantity' => 1],
                ],
            ])
            ->assertRedirect(route('pos.index'))
            ->assertSessionHasErrors('transaction_at');
    }

    public function test_vehicle_type_price_acts_as_base_wash_rate_and_addons_keep_individual_prices(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)->post(route('vehicle-types.store'), [
            'name' => 'SUV',
            'code' => 'SUV',
            'price' => '50.000',
            'description' => 'Mobil SUV',
        ])->assertRedirect();

        $vt = VehicleType::where('code', 'SUV')->firstOrFail();
        $this->assertSame(50000, $vt->price);

        $this->actingAs($owner)->post(route('services.store'), [
            'name' => 'Cuci Salju',
            'code' => 'WASH-01',
            'is_addon' => 0,
            'price' => 0,
            'estimated_minutes' => 30,
            'is_active' => 1,
        ])->assertRedirect(route('services.index'));

        $mainService = Service::where('code', 'WASH-01')->firstOrFail();
        $this->assertSame(0, $mainService->price);

        $addon = Service::factory()->create([
            'name' => 'Body Wax',
            'is_addon' => true,
            'price' => 25000,
        ]);
        $washer = Washer::factory()->create(['commission_type' => 'percentage', 'commission_value' => 10]);

        // Case A: Vehicle type (50,000) + main service (0) + addon (25,000) = 75,000
        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 5555 SUV',
            'vehicle_type_id' => $vt->id,
            'washer_id' => $washer->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $mainService->id, 'quantity' => 1, 'washer_id' => $washer->id],
                ['service_id' => $addon->id, 'quantity' => 1, 'washer_id' => $washer->id],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 5555 SUV')->firstOrFail();
        $this->assertSame(75000, $tx->subtotal);
        $this->assertSame(75000, $tx->total_amount);
        $this->assertSame(7500, $tx->washer_commission);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $tx->id,
            'service_id' => null,
            'service_name' => 'Cuci SUV',
            'unit_price' => 50000,
            'subtotal' => 50000,
        ]);

        // Case B: Vehicle type only (no items selected) = 50,000
        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 6666 SUV',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('transactions', [
            'plate_number' => 'B 6666 SUV',
            'subtotal' => 50000,
            'total_amount' => 50000,
        ]);
    }

    public function test_pos_works_without_plate_number_input(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vt = VehicleType::factory()->create(['name' => 'Motor Matic', 'code' => 'MTR']);
        $vt->syncBasePrice(20000);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('name="plate_number"', false)
            ->assertDontSee(__('pos.select_services'));

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('transactions', [
            'plate_number' => '-',
            'vehicle_type_id' => $vt->id,
            'total_amount' => 20000,
        ]);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Motor Matic');
    }
}
