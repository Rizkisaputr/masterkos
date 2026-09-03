<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Company;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\BillService;
use App\Services\ContractExtensionService;
use App\Services\DashboardService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpenEndedMonthlyContractTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_monthly_open_ended_create_succeeds_with_null_end_date(): void
    {
        [$tenant, $property, $room] = $this->rentalContext();
        $this->post(route('rental-contracts.store'), $this->payload($tenant, $property, $room, [
            'lease_term_type' => 'open_ended', 'end_date' => null,
        ]))->assertRedirect(route('rental-contracts.index'));

        $this->assertDatabaseHas('rental_contracts', [
            'tenant_id' => $tenant->id, 'end_date' => null, 'rental_cycle' => 'monthly',
            'billing_interval_months' => 1, 'next_due_date' => '2026-09-05', 'status' => 'active',
        ]);
    }

    public function test_open_ended_requires_complete_monthly_active_schedule(): void
    {
        [$tenant, $property, $room] = $this->rentalContext();
        $payload = $this->payload($tenant, $property, $room, [
            'lease_term_type' => 'open_ended', 'end_date' => null, 'rental_cycle' => 'quarterly',
            'billing_interval_months' => 3, 'next_due_date' => null, 'status' => 'draft',
        ]);
        $this->post(route('rental-contracts.store'), $payload)
            ->assertSessionHasErrors(['rental_cycle', 'billing_interval_months', 'next_due_date', 'status']);
    }

    public function test_open_ended_billing_continues_monthly_without_extension(): void
    {
        $contract = $this->scheduledContract(['end_date' => null, 'next_due_date' => '2026-09-05']);
        $service = app(BillService::class);
        $company = $contract->property->company;

        $first = $service->generateForCompany($company, CarbonImmutable::parse('2026-09-01'));
        $second = $service->generateForCompany($company, CarbonImmutable::parse('2026-10-01'));

        $this->assertCount(1, $first['generated']);
        $this->assertCount(1, $second['generated']);
        $this->assertSame('2026-11-05', $contract->fresh()->next_due_date->toDateString());
        $this->assertDatabaseCount('contract_extensions', 0);
    }

    public function test_extension_is_rejected_for_open_ended_contract(): void
    {
        $contract = $this->scheduledContract(['end_date' => null]);
        $this->expectException(ValidationException::class);
        app(ContractExtensionService::class)->create([
            'rental_contract_id' => $contract->id, 'previous_end_date' => '2026-09-30',
            'new_end_date' => '2026-10-31', 'previous_price' => 1000000,
            'new_price' => 1000000, 'extension_duration' => 1,
        ]);
    }

    public function test_checkout_sets_open_ended_end_date_and_completes_contract(): void
    {
        $contract = $this->scheduledContract(['end_date' => null]);
        CheckIn::factory()->create([
            'rental_contract_id' => $contract->id, 'tenant_id' => $contract->tenant_id,
            'room_id' => $contract->room_id,
        ]);
        $this->post(route('check-outs.store'), [
            'rental_contract_id' => $contract->id, 'check_out_at' => '2026-12-20 10:00:00',
        ])->assertRedirect(route('check-outs.index'));
        $this->assertDatabaseHas('rental_contracts', [
            'id' => $contract->id, 'end_date' => '2026-12-20', 'status' => 'completed',
        ]);
    }

    public function test_fixed_term_requires_end_date(): void
    {
        [$tenant, $property, $room] = $this->rentalContext();
        $this->post(route('rental-contracts.store'), $this->payload($tenant, $property, $room, [
            'lease_term_type' => 'fixed_term', 'end_date' => null,
        ]))->assertSessionHasErrors('end_date');
    }

    #[DataProvider('fixedCycles')]
    public function test_fixed_term_cycles_continue_to_work(string $cycle, int $interval): void
    {
        [$tenant, $property, $room] = $this->rentalContext();
        $this->post(route('rental-contracts.store'), $this->payload($tenant, $property, $room, [
            'lease_term_type' => 'fixed_term', 'end_date' => '2027-09-01',
            'rental_cycle' => $cycle, 'billing_interval_months' => $interval,
        ]))->assertSessionDoesntHaveErrors();
    }

    public static function fixedCycles(): array
    {
        return [['quarterly', 3], ['semiannual', 6], ['annual', 12]];
    }

    public function test_fixed_term_billing_stops_after_end_date(): void
    {
        $contract = $this->scheduledContract(['end_date' => '2026-09-30', 'next_due_date' => '2026-10-05']);
        $result = app(BillService::class)->generateForCompany($contract->property->company, CarbonImmutable::parse('2026-10-01'));
        $this->assertEmpty($result['generated']);
        $this->assertDatabaseCount('bills', 0);
        $this->assertSame('2026-10-05', $contract->fresh()->next_due_date->toDateString());
    }

    public function test_dashboard_and_report_count_open_ended_occupancy(): void
    {
        $contract = $this->scheduledContract(['end_date' => null]);
        $contract->room->update(['status' => 'occupied']);
        $stats = app(DashboardService::class)->getStats();
        $report = app(ReportService::class)->getOccupancyReport();
        $this->assertSame(1, $stats['active_contracts']);
        $this->assertSame(1, $stats['occupied_rooms']);
        $this->assertSame(1, $report['summary']['occupied']);
    }

    public function test_tenant_portal_templates_render_unspecified_end_date_label(): void
    {
        $show = file_get_contents(resource_path('js/Pages/TenantPortal/Contracts/Show.vue'));
        $index = file_get_contents(resource_path('js/Pages/TenantPortal/Contracts/Index.vue'));
        $this->assertStringContainsString('Tidak ditentukan', $show);
        $this->assertStringContainsString('Tidak ditentukan', $index);
    }

    public function test_existing_fixed_monthly_contract_remains_fixed(): void
    {
        $contract = $this->scheduledContract(['end_date' => '2027-08-31']);
        $this->assertSame('2027-08-31', $contract->fresh()->end_date->toDateString());
        $this->assertSame('monthly', $contract->rental_cycle->value);
    }

    public function test_company_isolation_does_not_allow_foreign_open_ended_contract_create(): void
    {
        $foreign = Company::factory()->create();
        $property = Property::factory()->create(['company_id' => $foreign->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'available']);
        $tenant = Tenant::factory()->create(['company_id' => $foreign->id]);
        $this->post(route('rental-contracts.store'), $this->payload($tenant, $property, $room, [
            'lease_term_type' => 'open_ended', 'end_date' => null,
        ]))->assertSessionHasErrors(['tenant_id', 'property_id', 'room_id']);
    }

    private function rentalContext(): array
    {
        $property = Property::factory()->create(['company_id' => $this->testCompany->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'available']);
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id, 'status' => 'active']);
        return [$tenant, $property, $room];
    }

    private function payload(Tenant $tenant, Property $property, Room $room, array $overrides = []): array
    {
        return array_merge([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'start_date' => '2026-09-01', 'end_date' => '2027-08-31', 'lease_term_type' => 'fixed_term',
            'rental_cycle' => 'monthly', 'rental_duration' => 12, 'rental_price' => 1000000,
            'billing_anchor_date' => '2026-09-05', 'billing_interval_months' => 1,
            'next_due_date' => '2026-09-05', 'late_fee_type' => 'none', 'status' => 'active',
        ], $overrides);
    }

    private function scheduledContract(array $overrides = []): RentalContract
    {
        [$tenant, $property, $room] = $this->rentalContext();
        return RentalContract::factory()->create(array_merge([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'rental_cycle' => 'monthly', 'billing_anchor_date' => '2026-09-05',
            'billing_interval_months' => 1, 'next_due_date' => '2026-09-05', 'status' => 'active',
        ], $overrides));
    }
}
