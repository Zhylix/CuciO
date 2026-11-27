<?php

namespace Tests\Feature;

use App\Exports\CarWashReportExport;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Service;
use App\Models\SheetSyncLog;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Models\Washer;
use App\Rules\IndonesianPlateNumber;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class Phase3ReportsUxFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_reports_and_exports_follow_active_user_locale(): void
    {
        $ownerId = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $ownerId->assignRole('owner');

        $ownerEn = User::factory()->create(['locale' => 'en', 'is_active' => true]);
        $ownerEn->assignRole('owner');

        // Indonesian locale
        $this->actingAs($ownerId)
            ->get(route('reports.index', ['type' => 'profit_loss']))
            ->assertOk()
            ->assertSee('Laba &amp; Rugi', false)
            ->assertSee('Omzet Bersih');

        $pdfId = $this->actingAs($ownerId)->get(route('reports.export-pdf', ['type' => 'profit_loss']));
        $pdfId->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfId->headers->get('content-type'));

        // English locale
        $this->actingAs($ownerEn)
            ->get(route('reports.index', ['type' => 'profit_loss']))
            ->assertOk()
            ->assertSee('Profit &amp; Loss', false)
            ->assertSee('Net Revenue');

        $excelEn = $this->actingAs($ownerEn)->get(route('reports.export-excel', ['type' => 'profit_loss']));
        $excelEn->assertOk();

        // Verify dataset headings directly per locale
        App::setLocale('id');
        $datasetId = app(ReportService::class)->getReportDataset('profit_loss', now()->startOfMonth(), now());
        $exportId = new CarWashReportExport($datasetId['title'], $datasetId['headers'], $datasetId['rows']);
        $this->assertSame(['Metrik', 'Jumlah (IDR)'], $exportId->headings());

        App::setLocale('en');
        $datasetEn = app(ReportService::class)->getReportDataset('profit_loss', now()->startOfMonth(), now());
        $exportEn = new CarWashReportExport($datasetEn['title'], $datasetEn['headers'], $datasetEn['rows']);
        $this->assertSame(['Metric', 'Amount (IDR)'], $exportEn->headings());
    }

    public function test_washer_commissions_report_calculates_fixed_and_percentage_and_filters_by_date(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $cashier = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $cashier->assignRole('cashier');

        $fixedWasher = Washer::factory()->create(['name' => 'Budi Fixed', 'commission_type' => 'fixed', 'commission_value' => 15000]);
        $pctWasher = Washer::factory()->create(['name' => 'Andi Pct', 'commission_type' => 'percentage', 'commission_value' => 20]);

        // Paid in range
        Transaction::create([
            'invoice_number' => 'INV-WC-001',
            'plate_number' => 'B 1111 WC',
            'washer_id' => $fixedWasher->id,
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'washer_commission' => $fixedWasher->calculateCommission(50000),
            'transaction_at' => Carbon::create(2026, 11, 20, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 11, 20, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        // Paid & Unpaid in range for percentage washer
        Transaction::create([
            'invoice_number' => 'INV-WC-002',
            'plate_number' => 'B 2222 WC',
            'washer_id' => $pctWasher->id,
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'washer_commission' => $pctWasher->calculateCommission(100000),
            'transaction_at' => Carbon::create(2026, 11, 21, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 11, 21, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        Transaction::create([
            'invoice_number' => 'INV-WC-003',
            'plate_number' => 'B 3333 WC',
            'washer_id' => $pctWasher->id,
            'cashier_id' => $owner->id,
            'wash_status' => 'ready',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'washer_commission' => $pctWasher->calculateCommission(50000),
            'transaction_at' => Carbon::create(2026, 11, 22, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        // Out of date range
        Transaction::create([
            'invoice_number' => 'INV-WC-004',
            'plate_number' => 'B 4444 WC',
            'washer_id' => $fixedWasher->id,
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'washer_commission' => 15000,
            'transaction_at' => Carbon::create(2026, 10, 1, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 10, 1, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        $report = app(ReportService::class)->getWasherCommissions(
            Carbon::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta'),
            Carbon::create(2026, 11, 30, 23, 59, 59, 'Asia/Jakarta')
        );

        $this->assertSame(2, $report['totals']['paid_transactions']);
        $this->assertSame(150000, $report['totals']['paid_revenue']);
        $this->assertSame(35000, $report['totals']['paid_commission']); // 15,000 + 20,000
        $this->assertSame(1, $report['totals']['unpaid_transactions']);
        $this->assertSame(10000, $report['totals']['unpaid_commission']);

        $this->actingAs($cashier)
            ->get(route('reports.index', ['type' => 'washer_commissions']))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('reports.index', [
                'type' => 'washer_commissions',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'washer_id' => $pctWasher->id,
            ]))
            ->assertOk()
            ->assertSee('data-label="Nama Pencuci">Andi Pct</td>', false)
            ->assertDontSee('data-label="Nama Pencuci">Budi Fixed</td>', false);
    }

    public function test_business_settings_owner_only_and_displayed_on_receipt(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $manager = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $manager->assignRole('manager');

        $this->actingAs($manager)->get(route('business-settings.edit'))->assertForbidden();

        $this->actingAs($owner)
            ->put(route('business-settings.update'), [
                'business_name' => 'CuciO Kemang',
                'tagline' => 'Kilau Maksimal',
                'address' => 'Jl. Kemang Raya No. 10',
                'phone' => '0812-0000-1111',
                'receipt_footer' => 'Sampai jumpa kembali!',
            ])
            ->assertRedirect(route('business-settings.edit'));

        $tx = Transaction::create([
            'invoice_number' => 'INV-RCP-001',
            'plate_number' => 'B 1234 RCP',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('transactions.receipt', $tx))
            ->assertOk()
            ->assertSee('CuciO Kemang')
            ->assertSee('Kilau Maksimal')
            ->assertSee('Jl. Kemang Raya No. 10')
            ->assertSee('0812-0000-1111')
            ->assertSee('Sampai jumpa kembali!');
    }

    public function test_indonesian_plate_number_validation_and_normalization(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);

        $this->assertSame('B 1234 XYZ', IndonesianPlateNumber::normalize('  b   1234   xyz  '));
        $this->assertSame('AB1234CD', IndonesianPlateNumber::normalize('ab1234cd'));

        // Valid lowercase + extra spaces -> normalized and saved
        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => '  b   1234   xyz ',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('transactions', ['plate_number' => 'B 1234 XYZ']);

        // Invalid plate formats rejected
        foreach (['12345', 'B XYZ', 'ABC 1234 XYZ', 'B 12345'] as $invalidPlate) {
            $this->actingAs($cashier)->post(route('transactions.store'), [
                'plate_number' => $invalidPlate,
                'vehicle_type_id' => $vt->id,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'items' => [['service_id' => $service->id, 'quantity' => 1]],
            ])->assertSessionHasErrors(['plate_number']);
        }
    }

    public function test_google_sheets_sync_without_credentials_shows_friendly_banner_and_logs_failure(): void
    {
        config([
            'sheets.enabled' => false,
            'sheets.spreadsheet_id' => '',
            'sheets.service_account_json_path' => storage_path('app/google/non-existent.json'),
        ]);

        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)
            ->get(route('sync-status.index'))
            ->assertOk()
            ->assertSee('Google Sheets Belum Dikonfigurasi')
            ->assertSee('GOOGLE_SHEETS_SPREADSHEET_ID');

        $this->actingAs($owner)
            ->post(route('sync-status.sync-now'))
            ->assertSessionHasErrors(['sheets']);

        $this->assertDatabaseHas('sheet_sync_logs', [
            'status' => 'failed',
            'action' => 'sync',
        ]);

        $log = SheetSyncLog::latest()->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('Stack trace', (string) $log->error_message);
    }

    public function test_save_as_customer_creates_customer_and_increments_visit_count_without_double_counting(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'plate_number' => 'B 7777 CUS',
            'vehicle_type_id' => $vt->id,
            'save_as_customer' => 1,
            'customer_name' => 'Pak Budi',
            'customer_phone' => '08123456789',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        $customer = Customer::where('plate_number', 'B 7777 CUS')->first();
        $this->assertNotNull($customer);
        $this->assertSame('Pak Budi', $customer->name);
        $this->assertSame(1, $customer->visit_count);

        // Second transaction with existing customer_id
        app(TransactionService::class)->create([
            'customer_id' => $customer->id,
            'plate_number' => 'B 7777 CUS',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ], $cashier);

        $this->assertSame(2, $customer->fresh()->visit_count);
    }

    public function test_transactions_reset_filter_visibility_and_dashboard_chart_axis_label(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pendapatan (Rp)');

        $this->actingAs($owner)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertDontSee('>' . __('app.reset') . '</a>', false);

        $this->actingAs($owner)
            ->get(route('transactions.index', ['payment_status' => 'unpaid']))
            ->assertOk()
            ->assertSee('>' . __('app.reset') . '</a>', false);
    }
}
