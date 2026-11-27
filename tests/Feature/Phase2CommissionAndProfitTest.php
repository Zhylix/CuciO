<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Washer;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2CommissionAndProfitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_per_item_washer_commission_with_proportional_discount_and_report_aggregation(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $washerA = Washer::factory()->create(['name' => 'Washer A', 'commission_type' => 'percentage', 'commission_value' => 10, 'is_active' => true]);
        $washerB = Washer::factory()->create(['name' => 'Washer B', 'commission_type' => 'percentage', 'commission_value' => 20, 'is_active' => true]);

        $s1 = Service::factory()->create(['price' => 100000, 'is_active' => true]);
        $s2 = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        // Subtotal = 200,000, Discount = 20,000 (10%) -> Total = 180,000
        // Item 1 (Washer A): net = 90,000 -> 10% = 9,000
        // Item 2 (Washer B): net = 90,000 -> 20% = 18,000
        // Tx washer_id is null (only item washers selected)
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 1234 COM',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'discount_amount' => 20000,
            'discount_reason' => 'Promo komisi per item',
            'items' => [
                ['service_id' => $s1->id, 'quantity' => 1, 'washer_id' => $washerA->id],
                ['service_id' => $s2->id, 'quantity' => 1, 'washer_id' => $washerB->id],
            ],
        ])->assertRedirect(route('pos.index'));

        $tx = Transaction::where('plate_number', 'B 1234 COM')->firstOrFail();
        $this->assertSame(27000, $tx->washer_commission);

        $report = app(ReportService::class)->getWasherCommissions(
            now('Asia/Jakarta')->startOfDay(),
            now('Asia/Jakarta')->endOfDay()
        );

        $rows = $report['rows']->keyBy('washer_id');
        $this->assertSame(9000, $rows[$washerA->id]['paid_commission']);
        $this->assertSame(18000, $rows[$washerB->id]['paid_commission']);
        $this->assertSame(27000, $report['totals']['paid_commission']);
    }

    public function test_percentage_commission_cannot_exceed_100_and_fixed_commission_is_capped_at_total(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)->post(route('washers.store'), [
            'name' => 'Invalid Washer',
            'commission_type' => 'percentage',
            'commission_value' => 150,
        ])->assertSessionHasErrors('commission_value');

        $this->actingAs($owner)->post(route('washers.store'), [
            'name' => 'Valid Washer',
            'commission_type' => 'percentage',
            'commission_value' => 100,
        ])->assertRedirect();

        $fixedWasher = Washer::factory()->create(['commission_type' => 'fixed', 'commission_value' => 50000]);
        $this->assertSame(30000, $fixedWasher->calculateCommission(30000));
        $this->assertSame(0, $fixedWasher->calculateCommission(-5000));
    }

    public function test_dashboard_profit_matches_summary_net_profit_including_washer_commissions(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $washer = Washer::factory()->create(['commission_type' => 'percentage', 'commission_value' => 20, 'is_active' => true]);
        $service = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 5555 PRF',
            'washer_id' => $washer->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $cat = ExpenseCategory::factory()->create(['code' => 'UTILITIES']);
        Expense::create([
            'expense_date' => now('Asia/Jakarta')->toDateString(),
            'expense_category_id' => $cat->id,
            'category' => 'utilities',
            'description' => 'Listrik',
            'amount' => 10000,
            'payment_method' => 'cash',
            'is_commission_payout' => false,
        ]);

        $reportService = app(ReportService::class);
        $dashboard = $reportService->getDashboardStats();
        $summary = $reportService->getSummary(now('Asia/Jakarta'), now('Asia/Jakarta'));

        // Net revenue 100,000 - Expense 10,000 - Commission 20,000 = 70,000
        $this->assertSame(70000, $summary['net_profit']);
        $this->assertSame($summary['net_profit'], $dashboard['today']['profit']);
    }

    public function test_commission_payout_expense_is_excluded_from_pl_expenses_to_prevent_double_counting(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $washer = Washer::factory()->create(['commission_type' => 'percentage', 'commission_value' => 20, 'is_active' => true]);
        $service = Service::factory()->create(['price' => 100000, 'is_active' => true]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 7777 DBL',
            'washer_id' => $washer->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ])->assertRedirect(route('pos.index'));

        $cat = ExpenseCategory::factory()->create(['code' => 'SALARY_COMMISSION']);

        // Record payout of 15,000 via Expenses with is_commission_payout = true
        $this->actingAs($owner)->post(route('expenses.store'), [
            'expense_date' => now('Asia/Jakarta')->toDateString(),
            'expense_category_id' => $cat->id,
            'description' => 'Bayar komisi washer',
            'amount' => 15000,
            'payment_method' => 'cash',
            'is_commission_payout' => 1,
        ])->assertRedirect(route('expenses.index'));

        $reportService = app(ReportService::class);
        $summary = $reportService->getSummary(now('Asia/Jakarta'), now('Asia/Jakarta'));

        // Commission payout is NOT counted in total_expenses (0), so net_profit = 100,000 - 0 - 20,000 = 80,000
        $this->assertSame(0, $summary['total_expenses']);
        $this->assertSame(20000, $summary['washer_commissions']);
        $this->assertSame(15000, $summary['commission_payouts']);
        $this->assertSame(5000, $summary['commission_outstanding']);
        $this->assertSame(80000, $summary['net_profit']);

        $dataset = $reportService->getReportDataset(
            'profit_loss',
            Carbon::today('Asia/Jakarta'),
            Carbon::today('Asia/Jakarta')
        );
        $labels = collect($dataset['rows'])->pluck(0)->all();
        $this->assertContains('Komisi Dibayar (Payout)', $labels);
        $this->assertContains('Sisa Komisi Terutang', $labels);
    }

    public function test_review_commission_candidates_command_is_read_only_and_filters_accurately(): void
    {
        $salaryCat = ExpenseCategory::factory()->create(['name' => 'Gaji & Komisi', 'code' => 'SALARY_COMMISSION']);
        $utilCat = ExpenseCategory::factory()->create(['name' => 'Listrik', 'code' => 'UTILITIES']);

        $candidateByCat = Expense::create([
            'expense_date' => '2026-11-10',
            'expense_category_id' => $salaryCat->id,
            'category' => 'salary_commission',
            'description' => 'Pembayaran mingguan',
            'amount' => 100000,
            'payment_method' => 'cash',
            'is_commission_payout' => false,
        ]);

        $candidateByDesc = Expense::create([
            'expense_date' => '2026-11-15',
            'expense_category_id' => $utilCat->id,
            'category' => 'utilities',
            'description' => 'Bon washer Andi',
            'amount' => 50000,
            'payment_method' => 'cash',
            'is_commission_payout' => false,
        ]);

        // Already flagged -> should NOT appear
        Expense::create([
            'expense_date' => '2026-11-16',
            'expense_category_id' => $salaryCat->id,
            'category' => 'salary_commission',
            'description' => 'Komisi sudah ditandai',
            'amount' => 75000,
            'payment_method' => 'cash',
            'is_commission_payout' => true,
        ]);

        // Unrelated expense -> should NOT appear
        Expense::create([
            'expense_date' => '2026-11-16',
            'expense_category_id' => $utilCat->id,
            'category' => 'utilities',
            'description' => 'Token listrik PLN',
            'amount' => 200000,
            'payment_method' => 'cash',
            'is_commission_payout' => false,
        ]);

        $this->artisan('expenses:review-commission-candidates', [
            '--from' => '2026-11-01',
            '--to' => '2026-11-30',
        ])
            ->expectsOutputToContain('Pembayaran mingguan')
            ->expectsOutputToContain('Bon washer Andi')
            ->doesntExpectOutputToContain('Komisi sudah ditandai')
            ->doesntExpectOutputToContain('Token listrik PLN')
            ->assertExitCode(0);

        // Read-only mode must NOT mutate database
        $this->assertFalse($candidateByCat->fresh()->is_commission_payout);
        $this->assertFalse($candidateByDesc->fresh()->is_commission_payout);
    }
}
