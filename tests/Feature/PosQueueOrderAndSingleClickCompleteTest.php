<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosQueueOrderAndSingleClickCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_pos_queue_displays_sequential_numbers_ordered_by_earliest_car_first(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 45000, 'is_active' => true]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 2222 TWO',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1111 ONE',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 3333 THR',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $txFirst = Transaction::where('plate_number', 'B 1111 ONE')->firstOrFail();
        $txSecond = Transaction::where('plate_number', 'B 2222 TWO')->firstOrFail();
        $txThird = Transaction::where('plate_number', 'B 3333 THR')->firstOrFail();

        $txFirst->update(['transaction_at' => now()->subMinutes(30)]);
        $txSecond->update(['transaction_at' => now()->subMinutes(20)]);
        $txThird->update(['transaction_at' => now()->subMinutes(10)]);

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSeeInOrder([
                '#1',
                'B 1111 ONE',
                '#2',
                'B 2222 TWO',
                '#3',
                'B 3333 THR',
            ]);
    }

    public function test_pos_queue_shows_single_click_complete_button_without_intermediate_status_buttons(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 50000, 'is_active' => true]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 4444 PAD',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 4444 PAD')->firstOrFail();
        $this->assertSame('waiting', $tx->wash_status);

        $response = $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk();

        $response
            ->assertSee('value="completed"', false)
            ->assertDontSee('value="washing"', false)
            ->assertDontSee('value="ready"', false)
            ->assertDontSee('&rarr; Sedang Dicuci', false)
            ->assertDontSee('&rarr; Siap Diambil', false);

        // Single click directly transitions waiting -> completed
        $this->actingAs($cashier)
            ->patch(route('transactions.status', $tx), [
                'wash_status' => 'completed',
            ])
            ->assertRedirect();

        $tx->refresh();
        $this->assertSame('completed', $tx->wash_status);
        $this->assertNotNull($tx->completed_at);

        // Paid & completed transaction leaves the active queue
        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('B 4444 PAD');
    }

    public function test_unpaid_waiting_queue_item_opens_unpaid_modal_on_single_click_complete(): void
    {
        $cashier = User::factory()->create(['is_active' => true, 'locale' => 'id']);
        $cashier->assignRole('cashier');

        $service = Service::factory()->create(['price' => 50000, 'is_active' => true]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 5555 UNP',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->actingAs($cashier)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('#1')
            ->assertSee('B 5555 UNP')
            ->assertSee('openUnpaidModal')
            ->assertDontSee('value="washing"', false)
            ->assertDontSee('value="ready"', false);
    }
}
