<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_deleted_expense_category_code_can_be_reused(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        // 1. Create a category
        $this->actingAs($manager)
            ->post(route('expense-categories.store'), [
                'name' => 'Operasional',
                'code' => 'ops',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category = ExpenseCategory::where('code', 'OPS')->firstOrFail();

        // 2. Duplicate active code (even lowercase) should fail validation
        $this->actingAs($manager)
            ->post(route('expense-categories.store'), [
                'name' => 'Operasional Duplikat',
                'code' => 'ops',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('code');

        // 3. Delete the category
        $this->actingAs($manager)
            ->delete(route('expense-categories.destroy', $category))
            ->assertRedirect();

        $this->assertSoftDeleted('expense_categories', ['id' => $category->id]);

        // 4. Reusing the same code after deletion should succeed
        $this->actingAs($manager)
            ->post(route('expense-categories.store'), [
                'name' => 'Operasional Baru',
                'code' => 'OPS',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expense_categories', [
            'name' => 'Operasional Baru',
            'code' => 'OPS',
            'deleted_at' => null,
        ]);
    }

    public function test_update_expense_category_allows_reusing_deleted_code_but_blocks_active_duplicate(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $deleted = ExpenseCategory::factory()->create(['code' => 'OLD_CODE', 'name' => 'Old']);
        $deleted->delete();

        $active = ExpenseCategory::factory()->create(['code' => 'ACTIVE_CODE', 'name' => 'Active']);
        $target = ExpenseCategory::factory()->create(['code' => 'TARGET_CODE', 'name' => 'Target']);

        // Updating to an active category's code should fail
        $this->actingAs($manager)
            ->put(route('expense-categories.update', $target), [
                'name' => 'Target Updated',
                'code' => 'active_code',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('code');

        // Updating to a soft-deleted category's code should succeed
        $this->actingAs($manager)
            ->put(route('expense-categories.update', $target), [
                'name' => 'Target Updated',
                'code' => 'old_code',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expense_categories', [
            'id' => $target->id,
            'code' => 'OLD_CODE',
            'name' => 'Target Updated',
        ]);
    }
}
