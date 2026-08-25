<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\DashboardService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class ReportingIsolationTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    private Company $companyB;
    private Property $propertyA;
    private Property $propertyB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
        $this->companyB = Company::factory()->create();
        $this->propertyA = Property::factory()->create(['company_id' => $this->testCompany->id, 'name' => 'Properti Laporan A']);
        $this->propertyB = Property::factory()->create(['company_id' => $this->companyB->id, 'name' => 'Properti Rahasia B']);

        Room::factory()->count(5)->create(['property_id' => $this->propertyA->id, 'status' => 'available']);
        Room::factory()->count(2)->create(['property_id' => $this->propertyB->id, 'status' => 'occupied']);
        Tenant::factory()->count(5)->create(['company_id' => $this->testCompany->id, 'status' => 'active']);
        Tenant::factory()->count(2)->create(['company_id' => $this->companyB->id, 'status' => 'active']);
        MaintenanceRequest::factory()->create(['property_id' => $this->propertyA->id, 'title' => 'Perawatan A']);
        MaintenanceRequest::factory()->create(['property_id' => $this->propertyB->id, 'title' => 'Perawatan Rahasia B']);
        Inventory::factory()->create(['property_id' => $this->propertyA->id, 'name' => 'Inventaris A', 'quantity' => 5]);
        Inventory::factory()->create(['property_id' => $this->propertyB->id, 'name' => 'Inventaris Rahasia B', 'quantity' => 20]);
        Expense::factory()->create(['property_id' => $this->propertyA->id, 'expense_date' => now(), 'amount' => 500000]);
        Expense::factory()->create(['property_id' => $this->propertyB->id, 'expense_date' => now(), 'amount' => 20000000]);
    }

    public function test_dashboard_aggregates_only_the_explicit_current_company(): void
    {
        $stats = app(DashboardService::class)->getStats();

        $this->assertSame(Property::where('company_id', $this->testCompany->id)->count(), $stats['total_properties']);
        $this->assertSame(Room::whereHas('property', fn ($query) => $query->where('company_id', $this->testCompany->id))->count(), $stats['total_rooms']);
        $this->assertSame(5, $stats['active_tenants']);
        $this->assertEquals(500000, $stats['monthly_expense']);
        $this->assertArrayNotHasKey('occupied', app(DashboardService::class)->getRoomStatusDistribution());
    }

    public function test_reports_and_export_rows_do_not_include_another_company(): void
    {
        $service = app(ReportService::class);
        $occupancy = $service->getOccupancyReport();
        $tenants = $service->getTenantReport();
        $maintenance = $service->getMaintenanceReport();
        $inventory = $service->getInventoryReport();
        $financial = $service->getMonthlyFinancials(1);

        $this->assertContains('Properti Laporan A', $occupancy['properties']->pluck('name')->all());
        $this->assertNotContains('Properti Rahasia B', $occupancy['properties']->pluck('name')->all());
        $this->assertSame(Room::whereHas('property', fn ($query) => $query->where('company_id', $this->testCompany->id))->count(), $occupancy['summary']['total_rooms']);
        $this->assertSame(5, $tenants['summary']['total']);
        $this->assertSame(['Perawatan A'], $maintenance['requests']->pluck('title')->all());
        $this->assertSame(['Inventaris A'], $inventory['inventories']->pluck('name')->all());
        $this->assertSame(5, $inventory['summary']['quantity']);
        $this->assertEquals(500000, $financial['expense'][0]['total']);
        $this->assertContains('Properti Laporan A', collect($service->getOccupancyExportRows())->pluck(0)->all());
        $this->assertNotContains('Properti Rahasia B', collect($service->getOccupancyExportRows())->pluck(0)->all());
        $this->assertCount(5, $service->getTenantExportRows());
    }

    public function test_cross_company_filter_identifier_cannot_change_the_scoped_dataset(): void
    {
        $response = $this->get(route('reports.occupancy', ['property_id' => $this->propertyB->id]));

        $response->assertOk()
            ->assertDontSee('Properti Laporan A')
            ->assertDontSee('Properti Rahasia B');
    }
}
