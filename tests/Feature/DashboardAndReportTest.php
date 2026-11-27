<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_dashboard_respects_user_ui_locale(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $response = $this->actingAs($owner)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Pendapatan Hari Ini');
        $response->assertSee('Grafik Pemasukan vs Pengeluaran 30 Hari');
    }

    public function test_only_owner_and_manager_can_access_reports_and_exports(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $manager = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $manager->assignRole('manager');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $stockKeeper = User::factory()->create(['is_active' => true]);
        $stockKeeper->assignRole('stock_keeper');

        $this->actingAs($cashier)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($stockKeeper)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.export-excel'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.export-pdf'))->assertForbidden();

        foreach (array_keys(ReportService::REPORT_TYPES) as $type) {
            $res = $this->actingAs($manager)->get(route('reports.index', ['type' => $type]));
            $res->assertOk();
            $res->assertSee(__('reports.report_types.' . $type));
        }

        $excel = $this->actingAs($owner)->get(route('reports.export-excel', ['type' => 'profit_loss']));
        $excel->assertOk();

        $pdf = $this->actingAs($owner)->get(route('reports.export-pdf', ['type' => 'profit_loss']));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }
}
