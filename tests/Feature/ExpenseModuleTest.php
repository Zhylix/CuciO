<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_expense_can_upload_private_receipt_and_serve_via_protected_route(): void
    {
        Storage::fake('local');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $category = ExpenseCategory::factory()->create(['code' => 'UTILITIES', 'name' => 'Water & Electricity']);
        $file = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

        $this->actingAs($manager)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'description' => 'PLN Bill',
            'amount' => 350000,
            'payment_method' => 'transfer',
            'paid_by' => 'Budi Manager',
            'receipt' => $file,
        ])->assertRedirect(route('expenses.index'));

        $expense = Expense::firstOrFail();
        $this->assertNotNull($expense->receipt_path);
        Storage::disk('local')->assertExists($expense->receipt_path);

        // Cashier cannot view private receipt
        $this->actingAs($cashier)
            ->get(route('expenses.receipt', $expense))
            ->assertForbidden();

        // Manager can view private receipt
        $this->actingAs($manager)
            ->get(route('expenses.receipt', $expense))
            ->assertOk();
    }

    public function test_inventory_purchase_automatically_creates_inventory_purchase_expense(): void
    {
        $stockKeeper = User::factory()->create(['is_active' => true]);
        $stockKeeper->assignRole('stock_keeper');

        $item = InventoryItem::factory()->create([
            'name' => 'Snow Wash Shampoo',
            'current_stock' => 100,
            'unit_cost' => 50,
        ]);

        app(InventoryService::class)->recordMovement(
            item: $item,
            type: 'purchase',
            quantity: 200,
            actor: $stockKeeper,
            unitCost: 60,
            notes: 'Restock drum'
        );

        // 200 * 60 = 12,000
        $this->assertDatabaseHas('expenses', [
            'category' => 'inventory_purchase',
            'amount' => 12000,
        ]);

        $this->assertDatabaseHas('expense_categories', [
            'code' => 'INVENTORY_PURCHASE',
            'name' => 'Inventory Purchase',
        ]);
    }

    public function test_expenses_index_displays_subtotal_per_category(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $util = ExpenseCategory::factory()->create(['code' => 'UTILITIES', 'name' => 'Listrik & Air']);
        $ops = ExpenseCategory::factory()->create(['code' => 'OPS', 'name' => 'Operasional']);

        Expense::factory()->create([
            'expense_category_id' => $util->id,
            'category' => 'utilities',
            'amount' => 150000,
            'user_id' => $manager->id,
        ]);
        Expense::factory()->create([
            'expense_category_id' => $util->id,
            'category' => 'utilities',
            'amount' => 50000,
            'user_id' => $manager->id,
        ]);
        Expense::factory()->create([
            'expense_category_id' => $ops->id,
            'category' => 'ops',
            'amount' => 75000,
            'user_id' => $manager->id,
        ]);

        $response = $this->actingAs($manager)->get(route('expenses.index'));

        $response->assertOk()
            ->assertViewHas('filteredTotal', 275000)
            ->assertViewHas('categorySubtotals', function ($subtotals) use ($util, $ops): bool {
                $byId = $subtotals->keyBy('expense_category_id');

                return ($byId->get($util->id)['subtotal'] ?? null) === 200000
                    && ($byId->get($util->id)['count'] ?? null) === 2
                    && ($byId->get($ops->id)['subtotal'] ?? null) === 75000
                    && ($byId->get($ops->id)['count'] ?? null) === 1;
            })
            ->assertSee('Listrik &amp; Air', false)
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 75.000');
    }
}
