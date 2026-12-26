<?php

namespace Tests\Feature;

use App\Exports\ExecutiveReportExport;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use App\Services\SalesReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeExpenseComparisonAndCustomerArrivalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    private function createTransaction(User $cashier, int $amount, Carbon $at, string $method = 'cash', int $commission = 0, ?Carbon $voidedAt = null): void
    {
        Transaction::withoutEvents(fn () => Transaction::create([
            'invoice_number' => 'INV-'.uniqid(),
            'plate_number' => 'B '.rand(1000, 9999).' XY',
            'cashier_id' => $cashier->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => $method,
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'washer_commission' => $commission,
            'transaction_at' => $at,
            'paid_at' => $at,
            'voided_at' => $voidedAt,
        ]));
    }

    public function test_separated_income_vs_expense_comparison_and_profit_or_loss_calculation(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $day1 = now()->subDay()->setTime(10, 0);
        $day2 = now()->setTime(11, 0);

        // Income: 100.000 (cash, commission 10.000) + 150.000 (qris, commission 15.000) = 250.000
        $this->createTransaction($owner, 100000, $day1, 'cash', 10000);
        $this->createTransaction($owner, 150000, $day2, 'qris', 15000);

        // Operational Expense: 80.000 (supplies) + 20.000 (utilities) = 100.000
        // Plus Washer Commission = 25.000 => Total Outflow = 125.000 => Net Profit = +125.000 (50.0% margin)
        Expense::withoutEvents(fn () => Expense::create([
            'expense_date' => $day1->toDateString(),
            'category' => 'supplies',
            'description' => 'Sabun cuci',
            'amount' => 80000,
            'payment_method' => 'cash',
            'user_id' => $owner->id,
            'is_commission_payout' => false,
        ]));
        Expense::withoutEvents(fn () => Expense::create([
            'expense_date' => $day2->toDateString(),
            'category' => 'utilities',
            'description' => 'Listrik',
            'amount' => 20000,
            'payment_method' => 'transfer',
            'user_id' => $owner->id,
            'is_commission_payout' => false,
        ]));

        $reportService = app(ReportService::class);
        $analysis = $reportService->getIncomeVsExpenseAnalysis(
            $day1->copy()->startOfDay(),
            $day2->copy()->endOfDay()
        );

        $this->assertSame(250000, $analysis['income']['net_revenue']);
        $this->assertSame(2, $analysis['income']['paid_transactions']);
        $this->assertSame(125000, $analysis['income']['avg_ticket']);
        $this->assertCount(2, $analysis['income']['by_payment_method']);

        $this->assertSame(100000, $analysis['expenses']['operational_expenses']);
        $this->assertSame(25000, $analysis['expenses']['washer_commissions']);
        $this->assertSame(125000, $analysis['expenses']['total_outflow']);
        $this->assertCount(2, $analysis['expenses']['by_category']);

        $this->assertSame(125000, $analysis['comparison']['net_result']);
        $this->assertSame('profit', $analysis['comparison']['status']);
        $this->assertSame(50.0, $analysis['comparison']['profit_margin_pct']);
        $this->assertSame(50.0, $analysis['comparison']['expense_ratio_pct']);
        $this->assertCount(2, $analysis['daily_series']);

        // Add large expense to trigger a deficit (minus)
        Expense::withoutEvents(fn () => Expense::create([
            'expense_date' => $day2->toDateString(),
            'category' => 'rent',
            'description' => 'Sewa lahan',
            'amount' => 200000,
            'payment_method' => 'transfer',
            'user_id' => $owner->id,
            'is_commission_payout' => false,
        ]));

        $lossAnalysis = $reportService->getIncomeVsExpenseAnalysis(
            $day1->copy()->startOfDay(),
            $day2->copy()->endOfDay()
        );

        $this->assertSame(-75000, $lossAnalysis['comparison']['net_result']);
        $this->assertSame('loss', $lossAnalysis['comparison']['status']);
    }

    public function test_daily_customer_arrival_percentage_analytics_and_excludes_voided(): void
    {
        $manager = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $manager->assignRole('manager');

        // H-2: 2 customers | H-1: 4 customers (+100% DoD) | Today: 3 customers (-25% DoD) + 1 voided (ignored)
        $h2 = now()->subDays(2)->setTime(9, 0);
        $h1 = now()->subDay()->setTime(10, 0);
        $today = now()->setTime(11, 0);

        $this->createTransaction($manager, 50000, $h2);
        $this->createTransaction($manager, 50000, $h2->copy()->addHour());

        for ($i = 0; $i < 4; $i++) {
            $this->createTransaction($manager, 50000, $h1->copy()->addMinutes($i * 15));
        }

        for ($i = 0; $i < 3; $i++) {
            $this->createTransaction($manager, 50000, $today->copy()->addMinutes($i * 15));
        }
        // Voided transaction must not count as customer arrival
        $this->createTransaction($manager, 50000, $today->copy()->addHours(2), 'cash', 0, now());

        $reportService = app(ReportService::class);
        $arrivals = $reportService->getDailyCustomerArrivalAnalytics(
            $h1->copy()->startOfDay(),
            $today->copy()->endOfDay()
        );

        $this->assertSame(7, $arrivals['summary']['total_customers']);
        $this->assertSame(3.5, $arrivals['summary']['avg_per_day']);
        $this->assertSame(1, $arrivals['summary']['up_days']);
        $this->assertSame(1, $arrivals['summary']['down_days']);

        $day1Row = $arrivals['rows'][0];
        $this->assertSame(4, $day1Row['customers']);
        $this->assertSame(2, $day1Row['previous_customers']);
        $this->assertSame(100.0, $day1Row['dod_percent']);
        $this->assertSame(57.1, $day1Row['share_percent']);

        $day2Row = $arrivals['rows'][1];
        $this->assertSame(3, $day2Row['customers']);
        $this->assertSame(4, $day2Row['previous_customers']);
        $this->assertSame(-25.0, $day2Row['dod_percent']);
        $this->assertSame(42.9, $day2Row['share_percent']);
    }

    public function test_reports_detailed_and_simple_modes_render_charts_and_export_properly(): void
    {
        $manager = User::factory()->create(['name' => 'Sari Manajer', 'locale' => 'id', 'is_active' => true]);
        $manager->assignRole('manager');

        $this->createTransaction($manager, 200000, now()->subDay()->setTime(10, 0), 'cash', 20000);
        $this->createTransaction($manager, 150000, now()->setTime(11, 0), 'qris', 15000);

        Expense::withoutEvents(fn () => Expense::create([
            'expense_date' => now()->toDateString(),
            'category' => 'supplies',
            'description' => 'Shampoo mobil',
            'amount' => 50000,
            'payment_method' => 'cash',
            'user_id' => $manager->id,
            'is_commission_payout' => false,
        ]));

        $params = [
            'type' => 'daily_income',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->toDateString(),
        ];

        // Detailed mode UI
        $this->actingAs($manager)
            ->get(route('reports.index', array_merge($params, ['report_mode' => 'detailed'])))
            ->assertOk()
            ->assertSee('Laporan Pemasukan (Terpisah)')
            ->assertSee('Laporan Pengeluaran (Terpisah)')
            ->assertSee('reportsIncomeVsExpenseChart', false)
            ->assertSee('reportsCustomerArrivalChart', false)
            ->assertSee('UNTUNG (SURPLUS)');

        // Simple mode UI
        $this->actingAs($manager)
            ->get(route('reports.index', array_merge($params, ['report_mode' => 'simple'])))
            ->assertOk()
            ->assertSee('reportsSimpleIncomeVsExpenseChart', false)
            ->assertSee('reportsSimpleCustomerArrivalChart', false)
            ->assertSee('Ringkasan Cepat Keuangan')
            ->assertDontSee('Laporan Pemasukan (Terpisah)');

        // Simple PDF export
        $simplePdf = $this->actingAs($manager)
            ->get(route('reports.export-pdf', array_merge($params, ['report_mode' => 'simple'])));
        $simplePdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $simplePdf->headers->get('content-type'));
        $this->assertStringContainsString('_simple_', (string) $simplePdf->headers->get('content-disposition'));

        // Simple Excel export has 1 concise sheet
        $reportService = app(ReportService::class);
        $salesService = app(SalesReportService::class);
        $simplePayload = $reportService->buildExecutiveReportPayload(
            'daily_income',
            now()->subDay()->startOfDay(),
            now()->endOfDay(),
            null,
            $manager,
            $salesService,
            'id',
            'simple'
        );
        $simpleExport = new ExecutiveReportExport($simplePayload);
        $this->assertCount(1, $simpleExport->sheets());

        $simpleExcel = $this->actingAs($manager)
            ->get(route('reports.export-excel', array_merge($params, ['report_mode' => 'simple'])));
        $simpleExcel->assertOk();
        $this->assertStringContainsString('_simple_', (string) $simpleExcel->headers->get('content-disposition'));
    }
}
