<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use App\Support\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RupiahFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_currency_idr_and_parse_idr(): void
    {
        $this->assertSame('Rp 0', Currency::idr(0));
        $this->assertSame('Rp 15.000', Currency::idr(15000));
        $this->assertSame('-Rp 15.000', Currency::idr(-15000));

        $this->assertSame(15000, Currency::parseIdr('Rp 15.000'));
        $this->assertSame(1500000, Currency::parseIdr('Rp 1.500.000'));
        $this->assertSame(15000, Currency::parseIdr('15000.00'));
        $this->assertSame(-15000, Currency::parseIdr('-Rp 15.000'));
        $this->assertSame(25000, Currency::parseIdr(25000));
        $this->assertNull(Currency::parseIdr(''));
        $this->assertNull(Currency::parseIdr(null));
    }

    public function test_formatted_rupiah_strings_are_accepted_by_financial_endpoints(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $category = ExpenseCategory::factory()->create(['code' => 'OPS', 'name' => 'Operational']);

        $this->actingAs($owner)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'description' => 'Sabun Mobil',
            'amount' => 'Rp 125.000',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $expense = Expense::latest('id')->firstOrFail();
        $this->assertSame(125000, (int) $expense->amount);

        $this->actingAs($owner)->post(route('services.store'), [
            'name' => 'Cuci Premium',
            'code' => 'CUCI-PREM',
            'price' => 'Rp 65.000',
            'estimated_minutes' => 30,
            'is_active' => 1,
        ])->assertRedirect();

        $service = Service::where('code', 'CUCI-PREM')->firstOrFail();
        $this->assertSame(65000, (int) $service->price);

        $vehicleType = VehicleType::create(['name' => 'SUV', 'code' => 'SUV', 'is_active' => true]);

        $this->actingAs($owner)->post(route('service-prices.store'), [
            'service_id' => $service->id,
            'vehicle_type_id' => $vehicleType->id,
            'price' => 'Rp 80.000',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('service_prices', [
            'service_id' => $service->id,
            'vehicle_type_id' => $vehicleType->id,
            'price' => 80000,
        ]);

        $this->actingAs($owner)->post(route('inventory-items.store'), [
            'sku' => 'SHM-01',
            'name' => 'Shampoo Salju',
            'unit' => 'liter',
            'current_stock' => 10,
            'min_stock' => 2,
            'unit_cost' => 'Rp 45.000',
            'is_active' => 1,
        ])->assertRedirect();

        $item = InventoryItem::where('sku', 'SHM-01')->firstOrFail();
        $this->assertSame(45000, (int) $item->unit_cost);

        $this->actingAs($owner)->post(route('washers.store'), [
            'name' => 'Andi',
            'commission_type' => 'fixed',
            'commission_value' => 'Rp 10.000',
        ])->assertRedirect();

        $this->assertDatabaseHas('washers', [
            'name' => 'Andi',
            'commission_type' => 'fixed',
            'commission_value' => 10000,
        ]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 9999 CW',
            'vehicle_type_id' => $vehicleType->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 'Rp 5.000',
            'discount_reason' => 'Diskon promo pembukaan',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'plate_number' => 'B 9999 CW',
            'discount_amount' => 5000,
            'total_amount' => 75000,
        ]);
    }

    public function test_views_render_rupiah_formatted_inputs_while_preserving_non_financial_number_inputs(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $category = ExpenseCategory::factory()->create(['code' => 'OPS', 'name' => 'Operational']);
        $expense = Expense::create([
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'category' => 'operational',
            'description' => 'Listrik',
            'amount' => 250000,
            'payment_method' => 'cash',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('expenses.edit', $expense))
            ->assertOk()
            ->assertSee('Rp 250.000');

        $this->actingAs($owner)
            ->get(route('services.create'))
            ->assertOk()
            ->assertSee('placeholder="Rp 0"', false)
            ->assertSee('name="estimated_minutes"', false);
    }
}
