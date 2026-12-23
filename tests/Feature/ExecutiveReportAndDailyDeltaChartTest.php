<?php

namespace Tests\Feature;

use App\Exports\ExecutiveReportExport;
use App\Exports\ExecutiveSummarySheetExport;
use App\Models\BusinessSetting;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use App\Services\SalesReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class ExecutiveReportAndDailyDeltaChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    private function createPaidTransaction(User $cashier, int $amount, Carbon $at): void
    {
        Transaction::withoutEvents(fn () => Transaction::create([
            'invoice_number' => 'INV-'.uniqid(),
            'plate_number' => 'B 1234 XY',
            'cashier_id' => $cashier->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'washer_commission' => 0,
            'transaction_at' => $at,
            'paid_at' => $at,
        ]));
    }

    public function test_daily_comparison_range_and_bar_chart_rendered_on_dashboard_sales_and_reports(): void
    {
        $manager = User::factory()->create([
            'name' => 'Rina Manajer',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $manager->assignRole('manager');

        // H-2: 100.000 | Kemarin (H-1): 150.000 (+50.000 Naik) | Hari Ini: 90.000 (-60.000 Turun)
        $this->createPaidTransaction($manager, 100000, now()->subDays(2)->setTime(10, 0));
        $this->createPaidTransaction($manager, 150000, now()->subDay()->setTime(11, 0));
        $this->createPaidTransaction($manager, 90000, now()->setTime(12, 0));

        $salesService = app(SalesReportService::class);
        $rangeRows = $salesService->getDailyComparisonRange(
            now()->subDay()->startOfDay(),
            now()->endOfDay()
        );

        $this->assertCount(2, $rangeRows);

        // First day in range (Yesterday) compares accurately against H-2 (100.000 -> 150.000 = +50.000)
        $yesterdayRow = $rangeRows->first();
        $this->assertSame(150000, $yesterdayRow['total']);
        $this->assertSame(100000, $yesterdayRow['previous']);
        $this->assertSame(50000, $yesterdayRow['difference']);
        $this->assertSame('up', $yesterdayRow['trend']);
        $this->assertSame(50.0, $yesterdayRow['percent']);

        // Second day in range (Today) compares against Yesterday (150.000 -> 90.000 = -60.000)
        $todayRow = $rangeRows->last();
        $this->assertSame(90000, $todayRow['total']);
        $this->assertSame(150000, $todayRow['previous']);
        $this->assertSame(-60000, $todayRow['difference']);
        $this->assertSame('down', $todayRow['trend']);
        $this->assertSame(-40.0, $todayRow['percent']);

        $movement = $salesService->getDailyMovementSummary($rangeRows);
        $this->assertSame(1, $movement['up_days']);
        $this->assertSame(1, $movement['down_days']);
        $this->assertSame(0, $movement['same_days']);
        $this->assertSame(50000, $movement['max_increase']['difference']);
        $this->assertSame(-60000, $movement['max_decrease']['difference']);

        // Dashboard renders bar chart & executive report download actions
        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('dashboardDailyDeltaChart', false)
            ->assertSee('Diagram Batang Harian: Peningkatan vs Penurunan Pemasukan')
            ->assertSee('Download Laporan Atasan (PDF)');

        // Sales page renders bar chart & executive report download actions
        $this->actingAs($manager)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('salesDailyDeltaChart', false)
            ->assertSee('Diagram Batang Harian: Peningkatan vs Penurunan Pemasukan')
            ->assertSee('Download Laporan Atasan (Excel)');

        // Reports daily_income renders bar chart & new daily comparison columns
        $this->actingAs($manager)
            ->get(route('reports.index', [
                'type' => 'daily_income',
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('reportsDailyDeltaChart', false)
            ->assertSee('Pemasukan Kemarin / H-1 (IDR)')
            ->assertSee('Selisih Naik/Turun (IDR)')
            ->assertSee('+Rp 50.000')
            ->assertSee('-Rp 60.000');
    }

    public function test_executive_report_pdf_and_excel_downloads_include_management_format_and_sanitize_formulas(): void
    {
        App::setLocale('id');

        BusinessSetting::query()->create([
            'business_name' => 'CuciO Cabang Sudirman',
            'tagline' => 'Bersih & Profesional',
            'address' => 'Jl. Jend. Sudirman No. 88',
            'phone' => '021-5551234',
        ]);

        $manager = User::factory()->create([
            'name' => 'Budi Santoso',
            'locale' => 'id',
            'is_active' => true,
        ]);
        $manager->assignRole('manager');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $this->createPaidTransaction($manager, 120000, now()->subDay()->setTime(10, 0));
        $this->createPaidTransaction($manager, 180000, now()->setTime(11, 0));

        Expense::withoutEvents(fn () => Expense::create([
            'expense_date' => now()->toDateString(),
            'category' => 'supplies',
            'description' => '=CMD("calc")',
            'amount' => 40000,
            'payment_method' => 'cash',
            'recorded_by' => $manager->id,
            'is_commission_payout' => false,
        ]));

        $reportService = app(ReportService::class);
        $salesService = app(SalesReportService::class);

        $payload = $reportService->buildExecutiveReportPayload(
            'expenses',
            now()->subDay()->startOfDay(),
            now()->endOfDay(),
            null,
            $manager,
            $salesService
        );

        $this->assertSame('CuciO Cabang Sudirman', $payload['business_name']);
        $this->assertSame('Budi Santoso', $payload['prepared_by_name']);
        $this->assertNotEmpty($payload['visual_bar_rows']);
        $this->assertNotEmpty($payload['executive_notes']);

        // Render formal PDF view HTML and verify boss report sections
        $renderedHtml = view('reports.pdf', [
            'payload' => $payload,
            'dataset' => $payload['dataset'],
            'startDate' => $payload['start_date'],
            'endDate' => $payload['end_date'],
            'generatedAt' => $payload['generated_at'],
        ])->render();

        $this->assertStringContainsString('LAPORAN EKSEKUTIF MANAJEMEN (REPORT KE ATASAN)', $renderedHtml);
        $this->assertStringContainsString('CuciO Cabang Sudirman', $renderedHtml);
        $this->assertStringContainsString('Pimpinan / Owner (CuciO Cabang Sudirman)', $renderedHtml);
        $this->assertStringContainsString('Budi Santoso (Manajer)', $renderedHtml);
        $this->assertStringContainsString('Visualisasi Diagram Batang Harian', $renderedHtml);
        $this->assertStringContainsString('Mengetahui &amp; Menyetujui (Atasan),', $renderedHtml);

        // Verify Excel multi-sheet structure & formula injection sanitization
        $excelExport = new ExecutiveReportExport($payload);
        $sheets = $excelExport->sheets();
        $this->assertCount(3, $sheets);
        $this->assertInstanceOf(ExecutiveSummarySheetExport::class, $sheets[0]);

        $summaryRows = $sheets[0]->array();
        $flattened = collect($summaryRows)->flatten()->filter(fn ($v) => is_string($v))->implode("\n");
        $this->assertStringContainsString("'=CMD(\"calc\")", $flattened);

        // Verify HTTP download responses & role authorization
        $this->actingAs($cashier)->get(route('reports.export-pdf'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.export-excel'))->assertForbidden();

        $pdfResponse = $this->actingAs($manager)->get(route('reports.export-pdf', [
            'type' => 'daily_income',
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->toDateString(),
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringContainsString('laporan_atasan_daily_income_', (string) $pdfResponse->headers->get('content-disposition'));

        $excelResponse = $this->actingAs($manager)->get(route('reports.export-excel', [
            'type' => 'daily_income',
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->toDateString(),
        ]));
        $excelResponse->assertOk();
        $this->assertStringContainsString('laporan_atasan_daily_income_', (string) $excelResponse->headers->get('content-disposition'));
    }

    public function test_english_and_bilingual_ui_and_executive_report_downloads(): void
    {
        BusinessSetting::query()->create([
            'business_name' => 'CuciO Central',
        ]);

        $managerEn = User::factory()->create([
            'name' => 'Alex Manager',
            'locale' => 'en',
            'is_active' => true,
        ]);
        $managerEn->assignRole('manager');

        $this->createPaidTransaction($managerEn, 100000, now()->subDay()->setTime(10, 0));
        $this->createPaidTransaction($managerEn, 140000, now()->setTime(11, 0));

        // English UI across Dashboard, Sales, and Reports
        $this->actingAs($managerEn)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Daily Bar Chart: Income Increase vs Decrease')
            ->assertSee('Download Executive Report (PDF)');

        $this->actingAs($managerEn)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Daily Bar Chart: Income Increase vs Decrease')
            ->assertSee('Download Language');

        $this->actingAs($managerEn)
            ->get(route('reports.index', ['type' => 'daily_income']))
            ->assertOk()
            ->assertSee('Yesterday / Prev Day (IDR)')
            ->assertSee('Increase/Decrease Delta (IDR)')
            ->assertSee('Status vs Prev Day');

        $reportService = app(ReportService::class);
        $salesService = app(SalesReportService::class);

        // Pure English payload
        $enPayload = $reportService->buildExecutiveReportPayload(
            'daily_income',
            now()->subDay()->startOfDay(),
            now()->endOfDay(),
            null,
            $managerEn,
            $salesService,
            'en'
        );

        $enHtml = view('reports.pdf', [
            'payload' => $enPayload,
            'dataset' => $enPayload['dataset'],
            'startDate' => $enPayload['start_date'],
            'endDate' => $enPayload['end_date'],
            'generatedAt' => $enPayload['generated_at'],
        ])->render();

        $this->assertStringContainsString('EXECUTIVE MANAGEMENT REPORT', $enHtml);
        $this->assertStringContainsString('Business Owner / Leadership (CuciO Central)', $enHtml);
        $this->assertStringContainsString('Alex Manager (Manager)', $enHtml);
        $this->assertStringContainsString('Daily Bar Chart Visualization', $enHtml);
        $this->assertStringContainsString('Acknowledged &amp; Approved By,', $enHtml);

        $enPdf = $this->actingAs($managerEn)->get(route('reports.export-pdf', [
            'type' => 'daily_income',
            'report_lang' => 'en',
        ]));
        $enPdf->assertOk();
        $this->assertStringContainsString('executive_report_daily_income_', (string) $enPdf->headers->get('content-disposition'));

        // Bilingual (Indonesian + English side-by-side) payload & download
        $biPayload = $reportService->buildExecutiveReportPayload(
            'daily_income',
            now()->subDay()->startOfDay(),
            now()->endOfDay(),
            null,
            $managerEn,
            $salesService,
            'bilingual'
        );

        $this->assertSame('Laporan Pemasukan Harian / Daily Income Report', $biPayload['dataset']['title']);

        $biHtml = view('reports.pdf', [
            'payload' => $biPayload,
            'dataset' => $biPayload['dataset'],
            'startDate' => $biPayload['start_date'],
            'endDate' => $biPayload['end_date'],
            'generatedAt' => $biPayload['generated_at'],
        ])->render();

        $this->assertStringContainsString('LAPORAN EKSEKUTIF MANAJEMEN (REPORT KE ATASAN) / EXECUTIVE MANAGEMENT REPORT', $biHtml);
        $this->assertStringContainsString('Omzet Bersih / Net Revenue', $biHtml);
        $this->assertStringContainsString('[ID]', $biHtml);
        $this->assertStringContainsString('[EN]', $biHtml);

        $biExcel = $this->actingAs($managerEn)->get(route('reports.export-excel', [
            'type' => 'daily_income',
            'report_lang' => 'bilingual',
        ]));
        $biExcel->assertOk();
        $this->assertStringContainsString('laporan_atasan_executive_report_daily_income_', (string) $biExcel->headers->get('content-disposition'));

        $biPdf = $this->actingAs($managerEn)->get(route('reports.export-pdf', [
            'type' => 'daily_income',
            'report_lang' => 'bilingual',
        ]));
        $biPdf->assertOk();
        $this->assertStringContainsString('laporan_atasan_executive_report_daily_income_', (string) $biPdf->headers->get('content-disposition'));
    }
}
