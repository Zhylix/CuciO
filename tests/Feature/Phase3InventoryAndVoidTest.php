<?php

namespace Tests\Feature;

use App\Exports\CarWashReportExport;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\ServiceRecipe;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Washer;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3InventoryAndVoidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_negative_stock_from_pos_is_preserved_and_marked_in_stock_balance_report(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $stockKeeper = User::factory()->create(['is_active' => true]);
        $stockKeeper->assignRole('stock_keeper');

        $item = InventoryItem::factory()->create([
            'current_stock' => 10,
            'min_stock' => 5,
            'unit_cost' => 100,
            'is_active' => true,
        ]);

        $service = Service::factory()->create(['price' => 50000, 'is_active' => true]);
        ServiceRecipe::create([
            'service_id' => $service->id,
            'inventory_item_id' => $item->id,
            'quantity_used' => 25,
        ]);

        // Stock 10, use 25 -> -15
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1010 MIN',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $this->assertEquals(-15.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'type' => 'usage',
            'quantity_change' => -25.00,
            'stock_before' => 10.00,
            'stock_after' => -15.00,
        ]);

        // Stock report marks negative item as Stok Minus
        $stockReport = app(ReportService::class)->getReportDataset('stock_balance', now(), now());
        $row = collect($stockReport['rows'])->firstWhere(0, $item->sku);
        $this->assertNotNull($row);
        $this->assertSame('Stok Minus', $row[5]);

        // Restock +50 at unit_cost 200 -> current_stock becomes 35, unit_cost becomes 200 (since old stock <= 0)
        $this->actingAs($stockKeeper)->post(route('inventory-purchases.store'), [
            'purchase_date' => now()->toDateString(),
            'inventory_item_id' => $item->id,
            'quantity' => 50,
            'unit_cost' => 200,
        ])->assertRedirect(route('inventory-purchases.index'));

        $this->assertEquals(35.0, (float) $item->fresh()->current_stock);
        $this->assertSame(200, $item->fresh()->unit_cost);
    }

    public function test_void_transaction_requires_reason_restores_stock_decrements_visit_and_is_idempotent(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $customer = Customer::factory()->create(['plate_number' => 'B 4040 VID', 'visit_count' => 0]);
        $washer = Washer::factory()->create(['commission_type' => 'percentage', 'commission_value' => 20, 'is_active' => true]);
        $item = InventoryItem::factory()->create(['current_stock' => 100, 'unit_cost' => 50, 'is_active' => true]);
        $service = Service::factory()->create(['price' => 80000, 'is_active' => true]);
        ServiceRecipe::create([
            'service_id' => $service->id,
            'inventory_item_id' => $item->id,
            'quantity_used' => 20,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'customer_id' => $customer->id,
            'plate_number' => 'B 4040 VID',
            'washer_id' => $washer->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 4040 VID')->firstOrFail();
        $this->assertEquals(80.0, (float) $item->fresh()->current_stock);
        $this->assertSame(1, $customer->fresh()->visit_count);

        // Cashier cannot void
        $this->actingAs($cashier)->delete(route('transactions.destroy', $tx), [
            'reason' => 'Salah input kasir',
        ])->assertForbidden();

        // Missing reason fails validation
        $this->actingAs($manager)->delete(route('transactions.destroy', $tx), [
            'reason' => 'abc',
        ])->assertSessionHasErrors('reason');

        // Manager voids transaction
        $this->actingAs($manager)->delete(route('transactions.destroy', $tx), [
            'reason' => 'Pelanggan membatalkan pesanan sebelum cuci',
        ])->assertRedirect(route('transactions.index'));

        $voided = Transaction::withTrashed()->findOrFail($tx->id);
        $this->assertNotNull($voided->voided_at);
        $this->assertSame($manager->id, $voided->voided_by);
        $this->assertSame('Pelanggan membatalkan pesanan sebelum cuci', $voided->void_reason);
        $this->assertFalse($voided->stock_deducted);
        $this->assertSoftDeleted('transactions', ['id' => $tx->id]);

        // Stock restored to 100 via void_return movement, visit_count back to 0, report revenue back to 0
        $this->assertEquals(100.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'type' => 'void_return',
            'quantity_change' => 20.00,
            'reference_type' => Transaction::class,
            'reference_id' => $tx->id,
        ]);
        $this->assertSame(0, $customer->fresh()->visit_count);

        $reportService = app(ReportService::class);
        $now = now('Asia/Jakarta');

        // P&L summary
        $summary = $reportService->getSummary($now, $now);
        $this->assertSame(0, $summary['net_revenue']);
        $this->assertSame(0, $summary['washer_commissions']);
        $this->assertCount(0, $summary['top_services']);

        // Dashboard (today / week / month)
        $dashboard = $reportService->getDashboardStats();
        $this->assertSame(0, $dashboard['today']['revenue']);
        $this->assertSame(0, $dashboard['week']['revenue']);
        $this->assertSame(0, $dashboard['month']['revenue']);
        $this->assertCount(0, $dashboard['top_services']);

        // Daily rows & Monthly rows
        $todayRow = $reportService->getDailyRows(1, $now, $now)->first();
        $this->assertSame(0, $todayRow['net_revenue']);
        $monthRow = $reportService->getMonthlyRows(1, $now, $now)->first();
        $this->assertSame(0, $monthRow['net_revenue']);

        // Washer commissions
        $commissions = $reportService->getWasherCommissions($now, $now);
        $this->assertSame(0, $commissions['totals']['paid_commission']);
        $this->assertCount(0, $commissions['rows']);

        // Transaction list does not show voided invoice
        $this->actingAs($manager)->get(route('transactions.index'))
            ->assertOk()
            ->assertDontSee($tx->invoice_number);

        // Customer list reflects decremented visit_count = 0
        $this->actingAs($manager)->get(route('customers.index'))
            ->assertOk();
        $this->assertSame(0, $customer->fresh()->visit_count);

        // Report datasets & CarWashReportExport exclude voided transaction
        $plDataset = $reportService->getReportDataset('profit_loss', $now, $now);
        $plExport = new CarWashReportExport($plDataset['title'], $plDataset['headers'], $plDataset['rows']);
        $this->assertSame('Rp 0', $plExport->array()[2][1]); // Net revenue = Rp 0

        $wcDataset = $reportService->getReportDataset('washer_commissions', $now, $now);
        $this->assertCount(0, $wcDataset['rows']);

        // Calling void/delete a second time is idempotent (no double stock restoration or visit_count change)
        app(TransactionService::class)->delete($voided, $manager, 'Double void attempt');
        $this->assertEquals(100.0, (float) $item->fresh()->current_stock);
        $this->assertSame(0, $customer->fresh()->visit_count);
        $this->assertSame(
            1,
            StockMovement::where('reference_type', Transaction::class)
                ->where('reference_id', $tx->id)
                ->where('type', 'void_return')
                ->count()
        );
    }

    public function test_stock_movement_purchase_requires_positive_unit_cost_and_creates_purchase_and_expense(): void
    {
        $stockKeeper = User::factory()->create(['is_active' => true]);
        $stockKeeper->assignRole('stock_keeper');

        $item = InventoryItem::factory()->create(['current_stock' => 10, 'unit_cost' => 100]);

        // Purchase via /stock-movements without unit_cost or unit_cost=0 is rejected
        $this->actingAs($stockKeeper)->post(route('stock-movements.store'), [
            'inventory_item_id' => $item->id,
            'type' => 'purchase',
            'quantity' => 10,
            'unit_cost' => 0,
        ])->assertSessionHasErrors('unit_cost');

        // Purchase via /inventory-purchases with unit_cost=0 is also rejected
        $this->actingAs($stockKeeper)->post(route('inventory-purchases.store'), [
            'purchase_date' => now()->toDateString(),
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'unit_cost' => 0,
        ])->assertSessionHasErrors('unit_cost');

        // Valid purchase via /stock-movements creates InventoryPurchase + Expense + Moving Average cost
        // Old: 10 * 100 = 1000; New: 10 * 200 = 2000; Moving Avg: 3000 / 20 = 150
        $this->actingAs($stockKeeper)->post(route('stock-movements.store'), [
            'inventory_item_id' => $item->id,
            'type' => 'purchase',
            'quantity' => 10,
            'unit_cost' => 200,
            'notes' => 'Beli lewat stock movements',
        ])->assertRedirect(route('stock-movements.index'));

        $this->assertEquals(20.0, (float) $item->fresh()->current_stock);
        $this->assertSame(150, $item->fresh()->unit_cost);
        $this->assertDatabaseHas('inventory_purchases', [
            'inventory_item_id' => $item->id,
            'quantity' => 10.00,
            'unit_cost' => 200,
            'total_cost' => 2000,
        ]);
        $this->assertDatabaseHas('expenses', [
            'category' => 'inventory_purchase',
            'amount' => 2000,
        ]);
    }

    public function test_moving_average_cost_calculation_on_inventory_purchase(): void
    {
        $stockKeeper = User::factory()->create(['is_active' => true]);
        $stockKeeper->assignRole('stock_keeper');

        $item = InventoryItem::factory()->create([
            'current_stock' => 10,
            'unit_cost' => 1000,
        ]);

        // 10 @ 1000 + 10 @ 2000 -> moving average 1500
        $this->actingAs($stockKeeper)->post(route('inventory-purchases.store'), [
            'purchase_date' => now()->toDateString(),
            'inventory_item_id' => $item->id,
            'quantity' => 10,
            'unit_cost' => 2000,
        ])->assertRedirect(route('inventory-purchases.index'));

        $this->assertEquals(20.0, (float) $item->fresh()->current_stock);
        $this->assertSame(1500, $item->fresh()->unit_cost);
    }
}
