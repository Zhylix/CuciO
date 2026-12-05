<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\ServiceRecipe;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosQueueDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_cashier_can_delete_todays_unpaid_active_queue_from_pos(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $customer = Customer::factory()->create(['plate_number' => 'B 1234 QUE', 'visit_count' => 0]);
        $item = InventoryItem::factory()->create(['current_stock' => 50, 'unit_cost' => 100, 'is_active' => true]);
        $service = Service::factory()->create(['price' => 45000, 'is_active' => true]);
        ServiceRecipe::create([
            'service_id' => $service->id,
            'inventory_item_id' => $item->id,
            'quantity_used' => 10,
        ]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'customer_id' => $customer->id,
            'plate_number' => 'B 1234 QUE',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 1234 QUE')->firstOrFail();

        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertSee($tx->invoice_number)
            ->assertSee('openDeleteModal');

        $this->actingAs($cashier)->delete(route('transactions.destroy', $tx), [
            'reason' => 'Pelanggan batal cuci sebelum diproses',
            'redirect_to' => 'pos',
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('transactions', ['id' => $tx->id]);
        $this->assertEquals(50.0, (float) $item->fresh()->current_stock);
        $this->assertSame(0, $customer->fresh()->visit_count);

        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee($tx->invoice_number);
    }

    public function test_cashier_cannot_delete_paid_completed_or_past_day_queue_items(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 50000, 'is_active' => true]);

        // 1. Paid active queue item
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 2222 PAD',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $paidTx = Transaction::where('plate_number', 'B 2222 PAD')->firstOrFail();

        $this->actingAs($cashier)->delete(route('transactions.destroy', $paidTx), [
            'reason' => 'Kasir mencoba hapus transaksi lunas',
            'redirect_to' => 'pos',
        ])->assertForbidden();

        // 2. Unpaid completed queue item
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 3333 CMP',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $completedUnpaidTx = Transaction::where('plate_number', 'B 3333 CMP')->firstOrFail();
        $completedUnpaidTx->update(['wash_status' => 'completed', 'completed_at' => now()]);

        $this->actingAs($cashier)->delete(route('transactions.destroy', $completedUnpaidTx), [
            'reason' => 'Kasir mencoba hapus transaksi selesai',
            'redirect_to' => 'pos',
        ])->assertForbidden();

        // 3. Past-day unpaid waiting queue item
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 4444 OLD',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $pastTx = Transaction::where('plate_number', 'B 4444 OLD')->firstOrFail();
        $pastTx->update(['transaction_at' => now('Asia/Jakarta')->subDay()]);

        $this->actingAs($cashier)->delete(route('transactions.destroy', $pastTx), [
            'reason' => 'Kasir mencoba hapus antrean kemarin',
            'redirect_to' => 'pos',
        ])->assertForbidden();
    }

    public function test_manager_can_delete_paid_queue_item_from_pos_and_reason_is_validated(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $service = Service::factory()->create(['price' => 60000, 'is_active' => true]);

        $this->actingAs($manager)->post(route('transactions.store'), [
            'plate_number' => 'B 5555 MGR',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 5555 MGR')->firstOrFail();

        // Short reason fails validation
        $this->actingAs($manager)->delete(route('transactions.destroy', $tx), [
            'reason' => 'abc',
            'redirect_to' => 'pos',
        ])->assertSessionHasErrors('reason');

        // Valid reason deletes and redirects to POS
        $this->actingAs($manager)->delete(route('transactions.destroy', $tx), [
            'reason' => 'Salah input transaksi lunas di kasir',
            'redirect_to' => 'pos',
        ])->assertRedirect(route('pos.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('transactions', ['id' => $tx->id]);
    }
}
