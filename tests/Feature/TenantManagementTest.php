<?php

namespace Tests\Feature;

use App\Models\ProspectiveTenant;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('superadmin');
        $this->actingAs($user);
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
        $data = Reservation::factory()->make()->toArray();
        $response = $this->post(route('reservations.store'), $data);
        $response->assertRedirect(route('reservations.index'));
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_tenant_can_be_created(): void
    {
        $data = Tenant::factory()->make()->toArray();
        $response = $this->post(route('tenants.store'), $data);
        $response->assertRedirect(route('tenants.index'));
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
        $data = RentalContract::factory()->make()->toArray();
        $response = $this->post(route('rental-contracts.store'), $data);
        $response->assertRedirect(route('rental-contracts.index'));
        $this->assertDatabaseCount('rental_contracts', 1);
    }

    public function test_check_in_can_be_created(): void
    {
        $tenant = Tenant::factory()->create();
        $contract = RentalContract::factory()->create();
        $response = $this->post(route('check-ins.store'), [
            'tenant_id' => $tenant->id,
            'rental_contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'check_in_at' => now()->toDateTimeString(),
            'handled_by' => auth()->id(),
        ]);
        $response->assertRedirect(route('check-ins.index'));
        $this->assertDatabaseCount('check_ins', 1);
    }

    public function test_check_out_can_be_created(): void
    {
        $tenant = Tenant::factory()->create();
        $contract = RentalContract::factory()->create();
        $response = $this->post(route('check-outs.store'), [
            'tenant_id' => $tenant->id,
            'rental_contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'check_out_at' => now()->toDateTimeString(),
            'handled_by' => auth()->id(),
        ]);
        $response->assertRedirect(route('check-outs.index'));
        $this->assertDatabaseCount('check_outs', 1);
    }
}
