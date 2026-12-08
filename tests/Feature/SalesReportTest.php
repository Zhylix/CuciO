<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Services\SalesReportService;
use App\Services\Sheets\SheetsFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    private function paidTx(int $amount, $at): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        Transaction::withoutEvents(fn () => Transaction::create([
            'invoice_number' => 'INV-'.uniqid(),
            'plate_number' => 'B 1 X',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'washer_commission' => 0,
            'transaction_at' => $at,
        ]));
    }

    public function test_comparison_and_rows_and_page(): void
    {
        app(RolePermissionService::class)->ensureRolesExist();
        $this->paidTx(50000, now());
        $this->paidTx(30000, now());
        $this->paidTx(60000, now()->subDay());

        $svc = app(SalesReportService::class);
        $cmp = $svc->getComparisons();
        $this->assertSame(80000, $cmp['day']['current']);
        $this->assertSame(60000, $cmp['day']['previous']);
        $this->assertSame('up', $cmp['day']['trend']);
        $this->assertSame(33.3, $cmp['day']['percent']);

        $daily = $svc->getDailyRows(7);
        $this->assertCount(7, $daily);
        $this->assertSame(80000, $daily->last()['total']);
        $this->assertSame(2, $daily->last()['transactions']);

        $rows = app(SheetsFormatter::class)->formatSalesRows($daily);
        $this->assertSame('TOTAL', end($rows)[0]);
        $this->assertSame(140000, end($rows)[2]);

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');
        $this->actingAs($owner)->get(route('sales.index', ['period' => 'monthly']))->assertOk();
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
    }
}
