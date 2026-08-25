<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Property;
use App\Models\ProspectiveTenant;
use App\Models\RentalContract;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class TenantOnboardingRentalContractRoomTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_onboarding_available_room_renders_prefilled_form_without_500(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'available');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);

        $this->get($this->onboardingUrl($tenant, $property, $room))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RentalContracts/Create')
                ->where('onboarding.tenant_id', $tenant->id)
                ->where('onboarding.property_id', $property->id)
                ->where('onboarding.room_id', $room->id)
                ->where('rooms.0.id', $room->id));
    }

    public function test_reserved_room_is_not_available_for_contract_form(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'reserved');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $prospect = ProspectiveTenant::factory()->create(['property_id' => $property->id]);
        Reservation::create([
            'reservation_number' => 'RSV-SAME-FLOW',
            'prospective_tenant_id' => $prospect->id,
            'property_id' => $property->id,
            'room_id' => $room->id,
            'planned_check_in_date' => now()->addWeek()->toDateString(),
            'rental_cycle' => 'monthly',
            'rental_duration' => 1,
            'rental_price' => 1000000,
            'status' => 'confirmed',
            'created_by' => auth()->id(),
        ]);

        $this->from(route('tenants.show', $tenant))
            ->get($this->onboardingUrl($tenant, $property, $room))
            ->assertRedirect(route('tenants.show', $tenant))
            ->assertSessionHasErrors(['room_id' => 'Kamar tidak tersedia untuk kontrak ini.']);
    }

    public function test_occupied_room_for_same_tenant_is_not_offered_again(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'occupied');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $this->activeContract($tenant, $property, $room);

        $this->from(route('tenants.show', $tenant))
            ->get($this->onboardingUrl($tenant, $property, $room))
            ->assertRedirect(route('tenants.show', $tenant))
            ->assertSessionHasErrors(['room_id' => 'Kamar tidak tersedia untuk kontrak ini.']);
    }

    public function test_occupied_room_for_another_tenant_is_a_friendly_validation_error(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'occupied');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $otherTenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $this->activeContract($otherTenant, $property, $room);

        $this->from(route('tenants.show', $tenant))
            ->get($this->onboardingUrl($tenant, $property, $room))
            ->assertRedirect(route('tenants.show', $tenant))
            ->assertSessionHasErrors(['room_id' => 'Kamar ini sudah ditempati penghuni lain.']);
    }

    public function test_foreign_company_room_tenant_and_property_are_not_found(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'available');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $foreignCompany = Company::factory()->create();
        [$foreignProperty, $foreignRoom] = $this->roomFor($foreignCompany, 'available');
        $foreignTenant = Tenant::factory()->create(['company_id' => $foreignCompany->id]);

        $this->get($this->onboardingUrl($tenant, $property, $foreignRoom))->assertNotFound();
        $this->get($this->onboardingUrl($foreignTenant, $property, $room))->assertNotFound();
        $this->get($this->onboardingUrl($tenant, $foreignProperty, $foreignRoom))->assertNotFound();
    }

    public function test_room_property_mismatch_returns_a_friendly_validation_error(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'available');
        [$otherProperty] = $this->roomFor($this->testCompany, 'available');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);

        $this->from(route('tenants.show', $tenant))
            ->get($this->onboardingUrl($tenant, $otherProperty, $room))
            ->assertRedirect(route('tenants.show', $tenant))
            ->assertSessionHasErrors(['room_id' => 'Kamar tidak sesuai dengan properti yang dipilih.']);
    }

    public function test_normal_create_only_lists_eligible_current_company_rooms(): void
    {
        [, $available] = $this->roomFor($this->testCompany, 'available');
        [, $reserved] = $this->roomFor($this->testCompany, 'reserved');
        [, $occupied] = $this->roomFor($this->testCompany, 'occupied');
        [, $foreign] = $this->roomFor(Company::factory()->create(), 'available');

        $this->get(route('rental-contracts.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('rooms', function ($rooms) use ($available, $reserved, $occupied, $foreign) {
                    $ids = collect($rooms)->pluck('id');

                    return $ids->contains($available->id)
                        && ! $ids->contains($reserved->id)
                        && ! $ids->contains($occupied->id)
                        && ! $ids->contains($foreign->id);
                }));
    }

    public function test_post_cannot_bypass_occupied_room_rule(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'occupied');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $otherTenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);
        $this->activeContract($otherTenant, $property, $room);

        $this->post(route('rental-contracts.store'), [
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'room_id' => $room->id,
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'rental_cycle' => 'monthly',
            'rental_duration' => 12,
            'rental_price' => 1000000,
            'late_fee_type' => 'fixed',
            'status' => 'active',
            'onboarding' => true,
        ])->assertSessionHasErrors(['room_id' => 'Kamar ini sudah ditempati penghuni lain.']);
    }

    public function test_tenant_create_only_lists_available_rooms(): void
    {
        [, $available] = $this->roomFor($this->testCompany, 'available');
        [, $occupied] = $this->roomFor($this->testCompany, 'occupied');
        [, $reserved] = $this->roomFor($this->testCompany, 'reserved');

        $this->get(route('tenants.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rooms', function ($rooms) use ($available, $occupied, $reserved) {
                $ids = collect($rooms)->pluck('id');

                return $ids->contains($available->id)
                    && ! $ids->contains($occupied->id)
                    && ! $ids->contains($reserved->id);
            }));
    }

    public function test_tenant_store_rejects_room_that_is_no_longer_available(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'occupied');

        $this->post(route('tenants.store'), [
            'name' => 'Tenant Kamar Terisi',
            'phone' => '081234567890',
            'status' => 'incoming',
            'historical_move_in_date_precision' => 'unknown',
            'property_id' => $property->id,
            'room_id' => $room->id,
        ])->assertSessionHasErrors([
            'room_id' => 'Kamar tidak tersedia atau sudah ditempati penghuni lain.',
        ]);

        $this->assertDatabaseMissing('tenants', ['name' => 'Tenant Kamar Terisi']);
    }

    public function test_contract_store_normalizes_blank_optional_amounts_to_database_defaults(): void
    {
        [$property, $room] = $this->roomFor($this->testCompany, 'available');
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);

        $this->post(route('rental-contracts.store'), [
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'room_id' => $room->id,
            'start_date' => '2026-08-01',
            'end_date' => '2026-09-01',
            'rental_cycle' => 'monthly',
            'rental_duration' => 1,
            'rental_price' => 1000000,
            'deposit_amount' => '',
            'administration_fee' => '',
            'due_day' => '',
            'billing_anchor_date' => '2026-08-01',
            'billing_interval_months' => 1,
            'next_due_date' => '2026-09-01',
            'late_fee_type' => 'percentage',
            'late_fee_amount' => '',
            'status' => 'draft',
            'notes' => 'tagihan pertama',
        ])->assertRedirect(route('rental-contracts.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rental_contracts', [
            'tenant_id' => $tenant->id,
            'deposit_amount' => 0,
            'administration_fee' => 0,
            'due_day' => 1,
            'late_fee_amount' => 0,
        ]);
    }

    private function roomFor(Company $company, string $status): array
    {
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create([
            'property_id' => $property->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'room_type_id' => $roomType->id,
            'status' => $status,
        ]);

        return [$property, $room];
    }

    private function activeContract(Tenant $tenant, Property $property, Room $room): RentalContract
    {
        return RentalContract::factory()->create([
            'tenant_id' => $tenant->id,
            'property_id' => $property->id,
            'room_id' => $room->id,
            'status' => 'active',
        ]);
    }

    private function onboardingUrl(Tenant $tenant, Property $property, Room $room): string
    {
        return route('rental-contracts.create', [
            'onboarding' => 1,
            'property_id' => $property->id,
            'room_id' => $room->id,
            'tenant_id' => $tenant->id,
        ]);
    }
}
