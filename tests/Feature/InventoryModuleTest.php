<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $stockKeeper;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();

        $this->stockKeeper = User::factory()->create(['is_active' => true]);
        $this->stockKeeper->assignRole('stock_keeper');
    }

    public function test_inventory_purchase_adds_stock_and_creates_automatic_expense(): void
    {
        $item = InventoryItem::factory()->create([
            'name' => 'Snow Shampoo',
            'current_stock' => 100,
            'min_stock' => 50,
            'unit_cost' => 25,
        ]);

        $this->actingAs($this->stockKeeper)
            ->post(route('inventory-purchases.store'), [
                'purchase_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity' => 500,
                'unit_cost' => 30,
                'notes' => 'Drum purchase',
            ])
            ->assertRedirect(route('inventory-purchases.index'));

        $this->assertEquals(600.0, (float) $item->fresh()->current_stock);
        // Moving average: (100 * 25 + 500 * 30) / 600 = 29.17 -> 29
        $this->assertSame(29, $item->fresh()->unit_cost);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'type' => 'purchase',
            'quantity_change' => 500.00,
        ]);
        $this->assertDatabaseHas('expenses', [
            'category' => 'inventory_purchase',
            'amount' => 15000,
        ]);
    }

    public function test_inventory_usage_decreases_stock_and_records_movement(): void
    {
        $item = InventoryItem::factory()->create([
            'current_stock' => 500,
            'min_stock' => 100,
        ]);

        $this->actingAs($this->stockKeeper)
            ->post(route('inventory-usages.store'), [
                'usage_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity' => 150,
                'notes' => 'Daily wash usage',
            ])
            ->assertRedirect(route('inventory-usages.index'));

        $this->assertEquals(350.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'type' => 'usage',
            'quantity_change' => -150.00,
            'stock_after' => 350.00,
        ]);
    }

    public function test_inventory_usage_is_rejected_when_stock_is_insufficient(): void
    {
        $item = InventoryItem::factory()->create([
            'current_stock' => 50,
            'min_stock' => 20,
        ]);

        $response = $this->actingAs($this->stockKeeper)
            ->post(route('inventory-usages.store'), [
                'usage_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity' => 100,
                'notes' => 'Too much usage',
            ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertEquals(50.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseCount('inventory_usages', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inventory_adjustment_requires_reason_and_updates_stock(): void
    {
        $item = InventoryItem::factory()->create(['current_stock' => 200]);

        $this->actingAs($this->stockKeeper)
            ->post(route('inventory-adjustments.store'), [
                'adjustment_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity_change' => -25,
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->stockKeeper)
            ->post(route('inventory-adjustments.store'), [
                'adjustment_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity_change' => -25,
                'reason' => 'Damaged bottle during opname',
            ])
            ->assertRedirect(route('inventory-adjustments.index'));

        $this->assertEquals(175.0, (float) $item->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'type' => 'adjustment',
            'quantity_change' => -25.00,
        ]);
    }
}
