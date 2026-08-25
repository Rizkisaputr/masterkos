<?php

namespace Tests\Feature;

use App\Models\ProspectiveTenant;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\User;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_prospective_tenant_can_be_created(): void
    {
        $data = ProspectiveTenant::factory()->make()->toArray();
        $response = $this->post(route('prospective-tenants.store'), $data);
        $response->assertRedirect(route('prospective-tenants.index'));
        $this->assertDatabaseCount('prospective_tenants', 1);
    }

    public function test_reservation_can_be_created(): void
    {
        $property = Property::factory()->create();
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'available']);
        $prospect = ProspectiveTenant::factory()->create(['property_id' => $property->id]);
        $data = Reservation::factory()->make([
            'property_id' => $property->id,
            'room_id' => $room->id,
            'prospective_tenant_id' => $prospect->id,
        ])->toArray();
        $response = $this->post(route('reservations.store'), $data);
        $response->assertRedirect(route('reservations.index'));
        $response->assertSessionHas('success', 'Data berhasil ditambahkan.');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'reserved']);
    }

    public function test_tenant_can_be_created(): void
    {
        $property = Property::factory()->create();
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'available']);
        $data = Tenant::factory()->make([
            'historical_move_in_date_precision' => 'unknown',
            'historical_move_in_date' => null,
        ])->toArray() + ['property_id' => $property->id, 'room_id' => $room->id];
        $response = $this->post(route('tenants.store'), $data);
        $tenant = Tenant::query()->firstOrFail();
        $response->assertRedirect(route('rental-contracts.create', [
            'tenant_id' => $tenant->id, 'property_id' => $property->id,
            'room_id' => $room->id, 'onboarding' => 1,
        ]));
        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_tenant_can_be_updated(): void
    {
        $tenant = Tenant::factory()->create();
        $response = $this->put(route('tenants.update', $tenant->id), [
            'name' => 'Updated Tenant',
            'phone' => '08123456789',
            'identity_number' => $tenant->identity_number,
            'gender' => 'male',
            'status' => 'active',
        ]);
        $response->assertRedirect(route('tenants.index'));
        $this->assertDatabaseHas('tenants', ['name' => 'Updated Tenant']);
    }

    public function test_rental_contract_can_be_created(): void
    {
        $property = Property::factory()->create();
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'available']);
        $data = RentalContract::factory()->make([
            'property_id' => $property->id,
            'room_id' => $room->id,
        ])->toArray();
        $response = $this->post(route('rental-contracts.store'), $data);
        $response->assertRedirect(route('rental-contracts.index'));
        $response->assertSessionHas('success', 'Data berhasil ditambahkan.');
        $this->assertDatabaseCount('rental_contracts', 1);
    }

    public function test_rental_contract_index_displays_saved_contracts(): void
    {
        $contract = RentalContract::factory()->create();

        $this->get(route('rental-contracts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RentalContracts/Index')
                ->has('rentalContracts.data', 1)
                ->where('rentalContracts.data.0.id', $contract->id));
    }

    public function test_rental_contract_edit_page_has_renderable_options(): void
    {
        $contract = RentalContract::factory()->create();

        $this->get(route('rental-contracts.edit', $contract->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RentalContracts/Edit')
                ->where('contract.id', $contract->id)
                ->has('tenants')
                ->has('properties')
                ->has('rooms'));
    }

    public function test_check_in_can_be_created(): void
    {
        $contract = RentalContract::factory()->create();
        $response = $this->post(route('check-ins.store'), [
            'rental_contract_id' => $contract->id,
            'check_in_at' => now()->toDateTimeString(),
        ]);
        $response->assertRedirect(route('check-ins.index'));
        $response->assertSessionHas('success', 'Data berhasil ditambahkan.');
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('rooms', ['id' => $contract->room_id, 'status' => 'occupied']);
        $this->assertDatabaseHas('tenants', ['id' => $contract->tenant_id, 'status' => 'active']);
        $this->assertDatabaseHas('rental_contracts', ['id' => $contract->id, 'status' => 'active']);
    }

    public function test_check_out_can_be_created(): void
    {
        $contract = RentalContract::factory()->create();
        CheckIn::factory()->create([
            'rental_contract_id' => $contract->id,
            'tenant_id' => $contract->tenant_id,
            'room_id' => $contract->room_id,
        ]);
        $response = $this->post(route('check-outs.store'), [
            'rental_contract_id' => $contract->id,
            'check_out_at' => now()->toDateTimeString(),
        ]);
        $response->assertRedirect(route('check-outs.index'));
        $response->assertSessionHas('success', 'Data berhasil ditambahkan.');
        $this->assertDatabaseCount('check_outs', 1);
        $this->assertDatabaseHas('rental_contracts', ['id' => $contract->id, 'status' => 'completed']);
        $this->assertDatabaseHas('rooms', ['id' => $contract->room_id, 'status' => 'available']);
        $this->assertDatabaseHas('tenants', ['id' => $contract->tenant_id, 'status' => 'checked_out']);
        $this->assertDatabaseHas('check_ins', ['rental_contract_id' => $contract->id]);
    }

    public function test_rental_create_pages_render_without_blank_page(): void
    {
        $this->get(route('reservations.create'))->assertOk();
        $this->get(route('rental-contracts.create'))->assertOk();
        $this->get(route('check-ins.create'))->assertOk();
        $this->get(route('check-outs.create'))->assertOk();
    }

    public function test_reservation_required_relations_return_validation_errors(): void
    {
        $this->post(route('reservations.store'), [])
            ->assertSessionHasErrors(['prospective_tenant_id', 'property_id', 'room_id', 'planned_check_in_date', 'rental_price']);
    }
}
